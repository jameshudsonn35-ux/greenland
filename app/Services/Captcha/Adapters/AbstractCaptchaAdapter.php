<?php

namespace App\Services\Captcha\Adapters;

use App\Services\Captcha\CaptchaResult;
use App\Services\Captcha\Contracts\CaptchaProvider;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

abstract class AbstractCaptchaAdapter implements CaptchaProvider
{
    public function __construct(protected array $config = [])
    {
    }

    abstract public function slug(): string;

    public function label(): string { return (string) ($this->config['label'] ?? $this->slug()); }
    public function siteKey(): string { return (string) ($this->config['site_key'] ?? ''); }
    public function scriptUrl(): string { return (string) ($this->config['script_url'] ?? ''); }
    public function responseField(): string { return (string) ($this->config['field'] ?? ''); }
    public function widgetClass(): string { return (string) ($this->config['widget_class'] ?? ''); }

    protected function secret(): string { return (string) ($this->config['secret'] ?? ''); }

    public function isConfigured(): bool
    {
        return $this->siteKey() !== '' && $this->secret() !== '' && ($this->config['verify_url'] ?? '') !== '';
    }

    /** Extra form fields some providers want (e.g. hCaptcha's sitekey). */
    protected function extraFields(): array
    {
        return [];
    }

    public function verify(string $token, ?string $ip): CaptchaResult
    {
        $token = trim($token);
        if ($token === '' || strlen($token) > 4096) {
            return CaptchaResult::failed('missing_token');
        }

        try {
            // The secret travels in the POST body, never in a URL.
            $response = Http::asForm()->acceptJson()
                ->connectTimeout(5)->timeout((int) config('captcha.timeout', 8))
                ->post((string) $this->config['verify_url'], array_filter([
                    'secret'   => $this->secret(),
                    'response' => $token,
                    'remoteip' => $ip,
                ] + $this->extraFields()));
        } catch (ConnectionException) {
            return CaptchaResult::unavailable('connection_failed');
        } catch (Throwable) {
            return CaptchaResult::unavailable('unexpected_error');
        }

        if ($response->serverError()) {
            return CaptchaResult::unavailable('http_' . $response->status());
        }

        $json = $response->json();
        if (! is_array($json)) {
            return CaptchaResult::unavailable('invalid_response');
        }

        if (($json['success'] ?? false) !== true) {
            $codes = collect((array) ($json['error-codes'] ?? []))
                ->map(fn ($c) => preg_replace('/[^a-z0-9\-_]/i', '', (string) $c))
                ->filter()->values()->all();

            return CaptchaResult::failed($codes[0] ?? 'rejected', $codes);
        }

        $hostname = isset($json['hostname']) ? (string) $json['hostname'] : null;

        if (config('captcha.enforce_hostname') && $hostname !== null) {
            $expected = parse_url((string) config('app.url'), PHP_URL_HOST);
            if ($expected && strcasecmp($expected, $hostname) !== 0) {
                return CaptchaResult::failed('hostname_mismatch');
            }
        }

        return CaptchaResult::passed($hostname);
    }
}