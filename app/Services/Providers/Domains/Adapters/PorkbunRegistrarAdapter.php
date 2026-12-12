<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

final class PorkbunRegistrarAdapter extends AbstractDomainRegistrarAdapter
{
    public function requiredCredentials(): array
    {
        return ['api_key', 'secret_api_key'];
    }

    public function checkAvailability(array $domains): array
    {
        $apiKey = $this->credential('api_key');
        $secretKey = $this->credential('secret_api_key');
        $results = [];

        foreach ($domains as $domain) {
            $response = $this->send(fn () => $this->http()
                ->asJson()
                ->post('https://api.porkbun.com/api/json/v3/domain/checkDomain/'.$domain, [
                    'apikey' => $apiKey,
                    'secretapikey' => $secretKey,
                ]));
            $json = $this->json($response);

            if (($json['status'] ?? null) !== 'SUCCESS' || ! is_array($json['response'] ?? null)) {
                throw $this->failure('provider_api_error');
            }

            $available = $this->boolean($json['response']['avail'] ?? null);

            if ($available === null) {
                throw $this->failure('invalid_provider_response');
            }

            $results[$domain] = $available
                ? DomainAvailabilityResult::available($this->price($json['response']['price'] ?? null))
                : DomainAvailabilityResult::taken();
        }

        return $this->complete($domains, $results);
    }
}
