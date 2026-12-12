<?php

namespace App\Http\Controllers;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;
use App\Services\Providers\Domains\DomainAvailabilityException;
use App\Services\Providers\Domains\DomainAvailabilityManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DomainSearchController extends Controller
{
    public function index(Request $request): RedirectResponse|View
    {
        if (auth()->check()) {
            return redirect()->route('domains.app.index', array_filter([
                'q' => mb_substr((string) $request->query('q', ''), 0, 253),
            ]));
        }

        return $this->domainSearchView($request);
    }

    public function app(Request $request): View
    {
        return $this->domainSearchView($request);
    }

    private function domainSearchView(Request $request): View
    {
        return view('domains.index', [
            'q' => mb_substr((string) $request->query('q', ''), 0, 253),
            'ready' => (bool) config('domains.checkout_enabled', false),
            'popular' => (array) config('domains.popular', []),
        ]);
    }

    public function plan(Request $request): JsonResponse
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        $domains = $this->domainPlan($q);

        return response()->json([
            'sld' => count($domains) > 0 ? explode('.', $domains[0])[0] : '',
            'domains' => $domains,
            'chunks' => array_chunk($domains, 8),
        ]);
    }

    public function check(Request $request, DomainAvailabilityManager $availability): JsonResponse
    {
        $validated = $request->validate([
            'domains' => ['required', 'array', 'max:8'],
            'domains.*' => ['required', 'string', 'max:253'],
        ]);

        $inputDomains = array_map(
            fn (mixed $domain): string => mb_strtolower(trim((string) $domain)),
            $validated['domains'],
        );
        $domains = array_values(array_unique($inputDomains));
        $validDomains = array_values(array_filter(
            $domains,
            fn (string $domain): bool => $this->isValidDomain($domain),
        ));
        $availabilityResults = [];

        if ($validDomains !== []) {
            try {
                $availabilityResults = $availability->check($validDomains);
            } catch (DomainAvailabilityException $exception) {
                Log::warning('Domain availability check failed.', [
                    'provider' => $exception->providerSlug,
                    'code' => $exception->safeCode,
                ]);

                $availabilityResults = array_fill_keys(
                    $validDomains,
                    DomainAvailabilityResult::unknown(),
                );
            }
        }

        $results = collect($inputDomains)
            ->map(function (string $domain) use ($availabilityResults): array {
                if (! $this->isValidDomain($domain)) {
                    return [
                        'domain' => $domain,
                        'status' => 'invalid',
                        'message' => __('Enter a valid domain name.'),
                        'quote' => '',
                    ];
                }

                $result = $availabilityResults[$domain];
                $message = match ($result->status) {
                    'taken' => __('This domain is already registered.'),
                    'unsupported' => __('This extension is not supported by the selected provider.'),
                    'restricted' => __('This domain cannot be registered through the selected provider.'),
                    'unknown' => __('Live availability could not be confirmed right now.'),
                    default => '',
                };

                return [
                    'domain' => $domain,
                    'status' => $result->status,
                    'message' => $message,
                    'quote' => $domain,
                    'price' => $result->price,
                    'currency' => $result->currency,
                ];
            })
            ->values();

        return response()->json(['results' => $results]);
    }

    public function checkout(Request $request): View
    {
        $domain = mb_strtolower(trim((string) $request->query('quote', '')));

        abort_unless($this->isValidDomain($domain), 422);

        return view('domains.checkout', [
            'domain' => $domain,
            'ready' => (bool) config('domains.checkout_enabled', false),
        ]);
    }

    public function storeCheckout(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:253'],
            'terms' => ['accepted'],
        ]);
        abort_unless($this->isValidDomain(mb_strtolower($validated['domain'])), 422);

        return back()
            ->withInput()
            ->with('error', __('Domain registration checkout is not open yet.'));
    }

    /** @return list<string> */
    private function domainPlan(string $q): array
    {
        if ($q === '') {
            return [];
        }

        $q = preg_replace('/^https?:\\/\\//', '', $q) ?? $q;
        $q = mb_strtolower(preg_replace('/^www\\./', '', $q) ?? $q);
        $q = rtrim($q, '.');

        $tlds = collect((array) config('domains.popular', []))
            ->pluck('tld')
            ->filter()
            ->take(8)
            ->map(fn (mixed $tld): string => ltrim((string) $tld, '.'))
            ->values();

        if (str_contains($q, '.')) {
            $domain = mb_substr($q, 0, 253);

            return $this->isValidDomain($domain) ? [$domain] : [];
        }

        $q = preg_replace('/[^a-z0-9-]/', '-', $q) ?? $q;
        $q = trim($q, '-');

        if ($q === '') {
            return [];
        }

        return $tlds->map(fn (string $tld): string => $q.'.'.$tld)->all();
    }

    private function isValidDomain(string $domain): bool
    {
        if (mb_strlen($domain) > 253 || ! str_contains($domain, '.')) {
            return false;
        }

        return (bool) preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', mb_strtolower($domain));
    }
}
