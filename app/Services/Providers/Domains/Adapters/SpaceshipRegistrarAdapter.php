<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

final class SpaceshipRegistrarAdapter extends AbstractDomainRegistrarAdapter
{
    public function requiredCredentials(): array
    {
        return ['api_key', 'api_secret'];
    }

    public function checkAvailability(array $domains): array
    {
        $response = $this->send(fn () => $this->http()
            ->withHeaders([
                'X-Api-Key' => $this->credential('api_key'),
                'X-Api-Secret' => $this->credential('api_secret'),
            ])
            ->acceptJson()
            ->asJson()
            ->post('https://spaceship.dev/api/v1/domains/available', ['domains' => $domains]));
        $json = $this->json($response);

        if (! is_array($json['domains'] ?? null)) {
            throw $this->failure('invalid_provider_response');
        }

        $results = [];

        foreach ($json['domains'] as $entry) {
            if (! is_array($entry)) {
                throw $this->failure('invalid_provider_response');
            }

            $domain = mb_strtolower((string) ($entry['domain'] ?? $entry['name'] ?? ''));
            $status = mb_strtolower((string) ($entry['result'] ?? ''));

            if ($domain === '') {
                throw $this->failure('invalid_provider_response');
            }

            $results[$domain] = match ($status) {
                'available' => DomainAvailabilityResult::available(),
                'taken' => DomainAvailabilityResult::taken(),
                'reserved' => DomainAvailabilityResult::restricted(),
                default => throw $this->failure('invalid_provider_response'),
            };
        }

        return $this->complete($domains, $results);
    }
}
