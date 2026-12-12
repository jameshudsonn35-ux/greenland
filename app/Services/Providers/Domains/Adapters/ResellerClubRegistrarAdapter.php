<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

final class ResellerClubRegistrarAdapter extends AbstractDomainRegistrarAdapter
{
    public function requiredCredentials(): array
    {
        return ['auth_userid', 'api_key'];
    }

    public function checkAvailability(array $domains): array
    {
        $userId = $this->credential('auth_userid');
        $apiKey = $this->credential('api_key');
        $results = [];

        foreach ($domains as $domain) {
            [$name, $tld] = explode('.', $domain, 2);
            $response = $this->send(fn () => $this->http()->get('https://domaincheck.httpapi.com/api/domains/available.json', [
                'auth-userid' => $userId,
                'api-key' => $apiKey,
                'domain-name' => $name,
                'tlds' => $tld,
            ]));
            $json = $this->json($response);
            $entry = $json[$domain] ?? $json[mb_strtolower($domain)] ?? null;

            if (! is_array($entry) || ! is_string($entry['status'] ?? null)) {
                throw $this->failure('invalid_provider_response');
            }

            $results[$domain] = match (mb_strtolower($entry['status'])) {
                'available' => DomainAvailabilityResult::available($this->price($entry['price'] ?? null)),
                'unavailable', 'notavailable', 'taken' => DomainAvailabilityResult::taken(),
                'reserved' => DomainAvailabilityResult::restricted(),
                default => throw $this->failure('provider_api_error'),
            };
        }

        return $this->complete($domains, $results);
    }
}
