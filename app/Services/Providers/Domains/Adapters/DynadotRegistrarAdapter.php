<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

final class DynadotRegistrarAdapter extends AbstractDomainRegistrarAdapter
{
    public function requiredCredentials(): array
    {
        return ['api_key'];
    }

    public function checkAvailability(array $domains): array
    {
        $apiKey = $this->credential('api_key');
        $results = [];

        foreach ($domains as $domain) {
            $response = $this->send(fn () => $this->http()->get('https://api.dynadot.com/api3.json', [
                'key' => $apiKey,
                'command' => 'search',
                'domain0' => $domain,
                'show_price' => 1,
                'currency' => 'USD',
            ]));
            $json = $this->json($response);
            $search = $json['SearchResponse'] ?? null;

            if (! is_array($search) || (string) ($search['ResponseCode'] ?? '') !== '0') {
                throw $this->failure('provider_api_error');
            }

            $rows = $search['SearchResults'] ?? null;
            $row = is_array($rows) && array_is_list($rows) ? ($rows[0] ?? null) : $rows;

            if (! is_array($row) || mb_strtolower((string) ($row['DomainName'] ?? '')) !== $domain) {
                throw $this->failure('invalid_provider_response');
            }

            $available = $this->boolean($row['Available'] ?? null);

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
