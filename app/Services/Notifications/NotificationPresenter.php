<?php

namespace App\Services\Notifications;

use App\Services\Notifications\Data\NotificationItem;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Route;

/**
 * Turns a stored notification into display-ready data.
 *
 * Payload contract (what a notification's toDatabase() should return):
 *   title  string  short headline
 *   body   string  optional detail ("message" is accepted too)
 *   route and parameters  optional named route destination
 *   url    string  optional same-site path, e.g. route('wallet.index', absolute: false)
 */
final class NotificationPresenter
{
    public function __construct(private readonly NotificationCatalog $catalog) {}

    public function present(DatabaseNotification $notification): NotificationItem
    {
        $data = is_array($notification->data) ? $notification->data : [];

        return new NotificationItem(
            id: (string) $notification->getKey(),
            title: $this->text($data['title'] ?? null, 140) ?: __('Notification'),
            body: $this->text($data['body'] ?? $data['message'] ?? null, 400),
            url: $this->destination($data),
            category: $this->catalog->categoryOf((string) $notification->type),
            unread: $notification->read_at === null,
            at: $notification->created_at ?? now(),
        );
    }

    private function text(mixed $value, int $max): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return mb_substr(trim(strip_tags((string) $value)), 0, $max);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function destination(array $data): ?string
    {
        $route = $data['route'] ?? null;

        if (is_string($route) && Route::has($route)) {
            $parameters = is_array($data['parameters'] ?? null) ? $data['parameters'] : [];
            $url = saferoute($route, $parameters, absolute: false);

            if ($url !== '#') {
                return $this->safeUrl($url);
            }
        }

        return $this->safeUrl($data['url'] ?? null);
    }

    /** Same-site paths, or absolute URLs on this site's own host. Everything else is dropped. */
    private function safeUrl(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $url = trim($value);

        if ($url === '' || preg_match('/[\x00-\x20\x7F]/', $url)) {
            return null;
        }

        // "/path" but not "//host" and not "/\host" (browsers treat the latter as protocol-relative).
        if (preg_match('~^/(?![/\\\\])~', $url)) {
            return $url;
        }

        if (! preg_match('~^https?://~i', $url)) {
            return null;
        }

        $host = parse_url($url, PHP_URL_HOST);
        $allowed = array_filter([
            parse_url((string) config('app.url'), PHP_URL_HOST),
            request()->getHost(),
        ], 'is_string');

        if (! is_string($host)) {
            return null;
        }

        foreach ($allowed as $candidate) {
            if (strcasecmp($host, $candidate) === 0) {
                return $url;
            }
        }

        return null;
    }
}