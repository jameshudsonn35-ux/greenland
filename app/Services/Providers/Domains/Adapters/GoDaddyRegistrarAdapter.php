<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

final class GoDaddyRegistrarAdapter extends AbstractDomainRegistrarAdapter
{
    public function requiredCredentials(): array
    {
        return ['api_token'];
    }

    public function checkAvailability(array $domains): array
    {
        $response = $this->send(fn () => $this->http()
            ->withToken($this->credential('api_token'))
            ->acceptJson()
            ->asJson()
            ->post('https://api.godaddy.com/v1/domains/available', $domains));
        $json = $this->json($response);
        $results = [];

        foreach ($json as $entry) {
            if (! is_array($entry) || ! is_string($entry['domain'] ?? null)) {
                throw $this->failure('invalid_provider_response');
            }

            $domain = mb_strtolower($entry['domain']);
            $available = $this->boolean($entry['available'] ?? null);

            if ($available === null) {
                throw $this->failure('invalid_provider_response');
            }

            $results[$domain] = $available
                ? DomainAvailabilityResult::available()
                : DomainAvailabilityResult::taken();
        }

        return $this->complete($domains, $results);
    }
}
