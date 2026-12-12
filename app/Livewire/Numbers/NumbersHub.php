<?php

namespace App\Livewire\Numbers;

use App\Enums\NumberActivationStatus;
use App\Enums\NumberRestrictionType;
use App\Exceptions\NumberPurchaseException;
use App\Models\Country;
use App\Models\NumberActivation;
use App\Models\NumberMessage;
use App\Models\NumberService;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Numbers\NumberOfferCatalog;
use App\Services\Numbers\NumberPurchaseService;
use App\Services\Numbers\NumberRateLimiter;
use App\Services\Numbers\NumberRestrictionResolver;
use App\Support\Numbers\NumberUi;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Layout('layouts.app')]
#[Title('Temporary numbers')]
class NumbersHub extends Component
{
    use WithPagination;

    private const TABS = ['all', 'active', 'completed', 'closed'];

    /** Selection state can only be changed by the methods below, never from the browser. */
    #[Locked]
    public ?string $countryIso = null;

    #[Locked]
    public ?string $serviceSlug = null;

    #[Locked]
    public ?int $currentId = null;

    #[Locked]
    public bool $codeSeen = false;

    #[Url(as: 'tab')]
    public string $tab = 'all';

    public string $orderSearch = '';

    public ?string $notice = null;

    public function mount(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'all';
        }
    }

    /* ───────────── Actions ───────────── */

    public function pickCountry(string $iso): void
    {
        $this->notice = null;

        if ($this->limited('select')) {
            return;
        }

        $iso = strtoupper(trim($iso));

        if (! collect($this->countries)->contains('iso', $iso)) {
            $this->notice = 'That country is not available right now.';

            return;
        }

        $this->countryIso = $iso;
        $this->serviceSlug = null;
    }

    public function clearCountry(): void
    {
        $this->countryIso = null;
        $this->serviceSlug = null;
    }

    public function pickService(string $slug): void
    {
        $this->notice = null;

        if ($this->countryIso === null) {
            $this->notice = 'Choose a country first.';

            return;
        }

        if ($this->limited('select')) {
            return;
        }

        if (! collect($this->services)->contains('slug', $slug)) {
            $this->notice = 'That app is not available right now.';

            return;
        }

        $this->serviceSlug = $slug;
    }

    public function clearService(): void
    {
        $this->serviceSlug = null;
    }

    public function openOrder(int $id): void
    {
        $this->notice = null;

        if ($this->limited('open')) {
            return;
        }

        $owned = NumberActivation::query()
            ->where('user_id', Auth::id())
            ->whereKey($id)
            ->exists();

        if (! $owned) {
            $this->notice = 'We could not find that order.';

            return;
        }

        $this->currentId = $id;
        $this->codeSeen = ($this->current['code'] ?? null) !== null;
    }

    public function closeOrder(): void
    {
        $this->currentId = null;
        $this->codeSeen = false;
    }

    /** The key comes from the browser only to make double clicks safe; the price is re-checked on the server. */
    public function buy(int $offerId, string $seenAmount, string $key): void
    {
        $this->notice = null;

        if (Auth::user() === null || $this->limited('buy')) {
            return;
        }

        if ($this->countryIso === null || $this->serviceSlug === null) {
            $this->notice = 'Choose a country and an app first.';

            return;
        }

        try {
            $activation = app(NumberPurchaseService::class)->purchase(
                Auth::user(), $offerId, $key, $seenAmount, request()->ip(), $this->countryIso, $this->serviceSlug,
            );
        } catch (NumberPurchaseException|CheckoutException $e) {
            $this->notice = $e->getMessage();

            return;
        } catch (Throwable $e) {
            report($e);
            $this->notice = 'We could not place your order. You were not charged.';

            return;
        }

        $this->currentId = (int) $activation->getKey();
        $this->codeSeen = false;
        $this->resetPage();
    }

    /**
     * Called by wire:poll while an order is waiting. Reads OUR database only;
     * it never calls a provider.
     */
    public function refreshCurrent(): void
    {
        if ($this->currentId === null || $this->limited('poll', silent: true)) {
            $this->skipRender();

            return;
        }

        $current = $this->current;

        if ($current === null) {
            $this->currentId = null;

            return;
        }

        if ($current['code'] !== null && ! $this->codeSeen) {
            $this->codeSeen = true;
            $this->dispatch('number-code-received');
        }
    }

    public function updatedTab(): void
    {
        if (! in_array($this->tab, self::TABS, true)) {
            $this->tab = 'all';
        }

        $this->resetPage();
    }

    public function updatedOrderSearch(): void
    {
        // Letters, digits, +, - and spaces only, so no LIKE wildcards can get through.
        $clean = preg_replace('/[^A-Za-z0-9+\- ]/', '', $this->orderSearch) ?? '';
        $this->orderSearch = mb_substr($clean, 0, 32);
        $this->resetPage();
    }

    /* ───────────── Data ───────────── */

    #[Computed]
    public function enabled(): bool
    {
        return setting_bool('services.temporary_numbers.enabled', false);
    }

    /** @return list<array{iso: string, name: string, dial: string, flag: string, search: string, pop: int, az: int}> */
    #[Computed]
    public function countries(): array
    {
        $allowed = $this->allowedCountryCodes();

        if ($allowed === []) {
            return [];
        }

        return Cache::remember('numbers.hub.countries.'.md5(implode(',', $allowed)), 300, function () use ($allowed): array {
            $rows = Country::query()
                ->where('is_active', true)
                ->where('allow_checkout', true)
                ->where(fn ($query) => $query->whereNull('risk_level')->orWhere('risk_level', '!=', 'blocked'))
                ->whereIn('iso2', $allowed)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'iso2', 'name', 'phone_code'])
                ->values();

            $azRank = $rows->sortBy(fn (Country $c) => mb_strtolower($c->name))->keys()->flip();

            return $rows->map(function (Country $country, int $index) use ($azRank): array {
                $dial = NumberUi::dial($country->phone_code);

                return [
                    'iso' => strtoupper($country->iso2),
                    'name' => $country->name,
                    'dial' => $dial,
                    'flag' => NumberUi::flag($country->iso2),
                    'search' => mb_strtolower($country->name.' '.$dial.' '.$country->iso2),
                    'pop' => $index,
                    'az' => (int) $azRank[$index],
                ];
            })->all();
        });
    }

    /** @return list<array{slug: string, name: string, description: string, code: string, color: string, restricted: bool}> */
    #[Computed]
    public function services(): array
    {
        $blocked = setting('numbers.prohibited_services', []);
        $blocked = is_array($blocked) ? array_map('strval', $blocked) : [];

        return Cache::remember('numbers.hub.services.'.md5(implode(',', $blocked)), 300, function () use ($blocked): array {
            return NumberService::query()
                ->where('is_active', true)
                ->whereNotIn('slug', $blocked)
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'slug', 'name', 'description', 'is_restricted'])
                ->map(fn (NumberService $service): array => [
                    'slug' => $service->slug,
                    'name' => $service->name,
                    'description' => (string) $service->description,
                    'code' => NumberUi::serviceCode($service->slug, $service->name),
                    'color' => NumberUi::serviceColor($service->slug),
                    'restricted' => (bool) $service->is_restricted,
                ])
                ->all();
        });
    }

    #[Computed]
    public function country(): ?array
    {
        return $this->countryIso === null
            ? null
            : collect($this->countries)->firstWhere('iso', $this->countryIso);
    }

    #[Computed]
    public function service(): ?array
    {
        return $this->serviceSlug === null
            ? null
            : collect($this->services)->firstWhere('slug', $this->serviceSlug);
    }

    #[Computed]
    public function restriction(): ?NumberRestrictionType
    {
        if ($this->countryIso === null || $this->serviceSlug === null) {
            return null;
        }

        $country = Country::query()->where('iso2', $this->countryIso)->first();
        $service = NumberService::query()->where('slug', $this->serviceSlug)->first();

        if ($country === null || $service === null) {
            return NumberRestrictionType::Blocked;
        }

        return app(NumberRestrictionResolver::class)->resolve($service, $country);
    }

    /** @return array<string, mixed>|null */
    #[Computed]
    public function current(): ?array
    {
        if ($this->currentId === null) {
            return null;
        }

        $activation = NumberActivation::query()
            ->where('user_id', Auth::id())
            ->whereKey($this->currentId)
            ->first();

        if ($activation === null) {
            return null;
        }

        [$services, $countries] = $this->lookups(collect([$activation]));
        $row = $this->present($activation, $services, $countries);
        $expires = $activation->expires_at ? CarbonImmutable::parse($activation->expires_at) : null;

        return $row + [
            'number' => in_array($row['group'], ['waiting', 'received'], true) ? $this->revealNumber($activation) : null,
            'code' => $this->latestCode($activation),
            'expires_at' => $expires?->getTimestamp(),
            'server_now' => now()->getTimestamp(),
            'total' => $this->windowSeconds($activation, $expires),
            'sms_count' => (int) $activation->sms_received_count,
        ];
    }

    /** @return list<array<string, mixed>> */
    #[Computed]
    public function offers(): array
    {
        if (! $this->enabled
            || $this->countryIso === null
            || $this->serviceSlug === null
            || $this->restriction === NumberRestrictionType::Blocked) {
            return [];
        }

        return app(NumberOfferCatalog::class)->forSelection($this->countryIso, $this->serviceSlug);
    }

    /** @return array<string, int> */
    #[Computed]
    public function counts(): array
    {
        $totals = ['all' => 0, 'active' => 0, 'completed' => 0, 'closed' => 0];

        $rows = NumberActivation::query()
            ->where('user_id', Auth::id())
            ->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        foreach ($rows as $status => $total) {
            $enum = NumberActivationStatus::tryFrom((string) $status);
            $group = $enum !== null ? NumberUi::status($enum)['group'] : 'closed';
            $tab = match ($group) {
                'waiting', 'review' => 'active',
                'received' => 'completed',
                default => 'closed',
            };

            $totals[$tab] += (int) $total;
            $totals['all'] += (int) $total;
        }

        return $totals;
    }

    /** @return Paginator */
    #[Computed]
    public function orders()
    {
        $query = NumberActivation::query()->where('user_id', Auth::id());

        $groups = NumberUi::tabGroups($this->tab);

        if ($groups !== null) {
            $query->whereIn('status', NumberUi::statusValuesForGroups($groups));
        }

        $search = trim($this->orderSearch);

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(fn ($q) => $q->where('reference', 'like', $like)->orWhere('phone_number_masked', 'like', $like));
        }

        $page = $query->latest('id')->simplePaginate((int) config('numbers.ui.orders_per_page', 8));

        [$services, $countries] = $this->lookups($page->getCollection());

        return $page->through(fn (NumberActivation $a): array => $this->present($a, $services, $countries));
    }

    public function render()
    {
        return view('livewire.numbers.numbers-hub');
    }

    /* ───────────── Internals ───────────── */

    private function limited(string $action, bool $silent = false): bool
    {
        $wait = app(NumberRateLimiter::class)->attempt($action, Auth::id(), request()->ip());

        if ($wait === null) {
            return false;
        }

        if (! $silent) {
            $this->notice = "You are doing that a little too fast. Please try again in {$wait} seconds.";
        }

        return true;
    }

    /** @return list<string> */
    private function allowedCountryCodes(): array
    {
        $codes = setting('numbers.country_allowlist', []);

        if (! is_array($codes)) {
            return [];
        }

        $codes = array_map(fn ($code) => strtoupper(trim((string) $code)), $codes);
        $codes = array_filter($codes, fn (string $code) => preg_match('/^[A-Z]{2}$/', $code) === 1);

        return array_values(array_unique($codes));
    }

    /** @return array{0: Collection, 1: Collection} */
    private function lookups(Collection $rows): array
    {
        $services = NumberService::query()
            ->whereIn('id', $rows->pluck('number_service_id')->filter()->unique()->all())
            ->get(['id', 'slug', 'name'])
            ->keyBy('id');

        $countries = Country::query()
            ->whereIn('id', $rows->pluck('country_id')->filter()->unique()->all())
            ->get(['id', 'iso2', 'name', 'phone_code'])
            ->keyBy('id');

        return [$services, $countries];
    }

    /** @return array<string, mixed> */
    private function present(NumberActivation $a, Collection $services, Collection $countries): array
    {
        $service = $services->get($a->number_service_id);
        $country = $countries->get($a->country_id);
        $status = NumberUi::status($a->status);

        return [
            'id' => (int) $a->getKey(),
            'reference' => (string) $a->reference,
            'service' => $service?->name ?? 'Service',
            'service_code' => NumberUi::serviceCode($service?->slug, $service?->name),
            'tone' => NumberUi::serviceColor($service?->slug),
            'country' => $country?->name ?? '',
            'flag' => NumberUi::flag($country?->iso2),
            'masked' => $a->phone_number_masked ?: 'Number pending',
            'price' => NumberUi::money((string) $a->quoted_price, $a->quote_currency),
            'group' => $status['group'],
            'label' => $status['label'],
            'chip' => $status['tone'],
            'refund' => $this->refundLabel($a),
            'ago' => $a->created_at ? CarbonImmutable::parse($a->created_at)->diffForHumans() : '',
        ];
    }

    private function refundLabel(NumberActivation $a): ?string
    {
        $state = $a->refund_state;

        if ($state === null) {
            return null;
        }

        $name = $state instanceof \BackedEnum ? $state->name : (string) $state;

        if ($name === '' || preg_match('/^(none|not_?required|not_?applicable)$/i', str_replace(' ', '', $name)) === 1) {
            return null;
        }

        return Str::headline($name);
    }

    /** Full number only for the owner of an open order; a decrypt problem is reported, never shown. */
    private function revealNumber(NumberActivation $a): ?string
    {
        try {
            $number = $a->phone_number;
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return is_string($number) && $number !== '' ? $number : null;
    }

    private function latestCode(NumberActivation $a): ?string
    {
        try {
            $message = NumberMessage::query()
                ->where('number_activation_id', $a->getKey())
                ->where('retention_expires_at', '>', now())
                ->latest('received_at')
                ->first();

            $code = $message?->code;
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return filled($code) ? (string) $code : null;
    }

    private function windowSeconds(NumberActivation $a, ?CarbonImmutable $expires): int
    {
        $start = $a->allocated_at ?? $a->requested_at ?? $a->created_at;

        if ($expires !== null && $start !== null) {
            return max(1, $expires->getTimestamp() - CarbonImmutable::parse($start)->getTimestamp());
        }

        return max(60, (int) setting('numbers.default_expiry_minutes', 10) * 60);
    }
}
