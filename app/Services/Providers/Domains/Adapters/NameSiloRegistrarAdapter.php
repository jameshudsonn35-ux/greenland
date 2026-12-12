<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

final class NameSiloRegistrarAdapter extends AbstractDomainRegistrarAdapter
{
    public function requiredCredentials(): array
    {
        return ['api_key'];
    }

    public function checkAvailability(array $domains): array
    {
        $response = $this->send(fn () => $this->http()->get('https://www.namesilo.com/apibatch/checkRegisterAvailability', [
            'version' => 1,
            'type' => 'json',
            'key' => $this->credential('api_key'),
            'domains' => implode(',', $domains),
        ]));
        $json = $this->json($response);
        $reply = $json['reply'] ?? null;

        if (! is_array($reply) || (int) ($reply['code'] ?? 0) !== 300) {
            throw $this->failure('provider_api_error');
        }

        $results = [];

        foreach ([
            'available' => 'available',
            'unavailable' => 'taken',
            'invalid' => 'unsupported',
        ] as $bucket => $status) {
            foreach ($this->entries($reply[$bucket] ?? []) as $entry) {
                $domain = mb_strtolower(is_string($entry)
                    ? $entry
                    : (string) ($entry['domain'] ?? $entry['$t'] ?? ''));

                if ($domain === '') {
                    throw $this->failure('invalid_provider_response');
                }

                $results[$domain] = match ($status) {
                    'available' => DomainAvailabilityResult::available($this->price(is_array($entry) ? ($entry['price'] ?? null) : null)),
                    'taken' => DomainAvailabilityResult::taken(),
                    default => DomainAvailabilityResult::unsupported(),
                };
            }
        }

        return $this->complete($domains, $results);
    }

    /**
     * @return list<array<string, mixed>|string>
     */
    private function entries(mixed $bucket): array
    {
        if (! is_array($bucket) || $bucket === []) {
            return [];
        }

        if (isset($bucket['domain']) && is_array($bucket['domain'])) {
            $bucket = $bucket['domain'];
        } elseif (array_key_exists('domain', $bucket) || array_key_exists('$t', $bucket)) {
            $bucket = [$bucket];
        } elseif (! array_is_list($bucket)) {
            $bucket = [$bucket];
        }

        return array_values(array_filter(
            $bucket,
            fn (mixed $entry): bool => is_array($entry) || is_string($entry),
        ));
    }
}
