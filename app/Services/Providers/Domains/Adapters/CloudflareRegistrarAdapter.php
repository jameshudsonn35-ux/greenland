<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

final class CloudflareRegistrarAdapter extends AbstractDomainRegistrarAdapter
{
    public function requiredCredentials(): array
    {
        return ['account_id', 'api_token'];
    }

    public function checkAvailability(array $domains): array
    {
        $accountId = $this->credential('account_id');
        $token = $this->credential('api_token');
        $url = 'https://api.cloudflare.com/client/v4/accounts/'.rawurlencode($accountId).'/registrar/domain-check';

        $response = $this->send(fn () => $this->http()
            ->withToken($token)
            ->acceptJson()
            ->asJson()
            ->post($url, ['domains' => $domains]));
        $json = $this->json($response);

        if (($json['success'] ?? false) !== true || ! is_array($json['result']['domains'] ?? null)) {
            throw $this->failure('invalid_provider_response');
        }

        $results = [];

        foreach ($json['result']['domains'] as $entry) {
            if (! is_array($entry) || ! is_string($entry['name'] ?? null)) {
                throw $this->failure('invalid_provider_response');
            }

            $domain = mb_strtolower($entry['name']);
            $registrable = $this->boolean($entry['registrable'] ?? null);

            if ($registrable === null) {
                throw $this->failure('invalid_provider_response');
            }

            if ($registrable) {
                $pricing = is_array($entry['pricing'] ?? null) ? $entry['pricing'] : [];
                $results[$domain] = DomainAvailabilityResult::available(
                    $this->price($pricing['registration_cost'] ?? null),
                    is_string($pricing['currency'] ?? null) ? $pricing['currency'] : null,
                );
            } elseif (($entry['reason'] ?? null) === 'domain_unavailable') {
                $results[$domain] = DomainAvailabilityResult::taken();
            } else {
                $results[$domain] = DomainAvailabilityResult::unsupported();
            }
        }

        return $this->complete($domains, $results);
    }
}
