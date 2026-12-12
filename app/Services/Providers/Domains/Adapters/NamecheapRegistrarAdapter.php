<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

final class NamecheapRegistrarAdapter extends AbstractDomainRegistrarAdapter
{
    public function requiredCredentials(): array
    {
        return ['api_user', 'api_key', 'username', 'client_ip'];
    }

    public function checkAvailability(array $domains): array
    {
        $response = $this->send(fn () => $this->http()->get('https://api.namecheap.com/xml.response', [
            'ApiUser' => $this->credential('api_user'),
            'ApiKey' => $this->credential('api_key'),
            'UserName' => $this->credential('username'),
            'ClientIp' => $this->credential('client_ip'),
            'Command' => 'namecheap.domains.check',
            'DomainList' => implode(',', $domains),
        ]));

        $previousErrorMode = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($response->body(), \SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        if ($xml === false || (string) ($xml['Status'] ?? '') !== 'OK') {
            throw $this->failure('provider_api_error');
        }

        $results = [];
        $rows = $xml->CommandResponse->DomainCheckResult ?? [];

        foreach ($rows as $row) {
            $domain = mb_strtolower((string) ($row['Domain'] ?? ''));
            $available = $this->boolean((string) ($row['Available'] ?? ''));

            if ($domain === '' || $available === null) {
                throw $this->failure('invalid_provider_response');
            }

            $results[$domain] = $available
                ? DomainAvailabilityResult::available($this->price((string) ($row['PremiumRegistrationPrice'] ?? '')))
                : DomainAvailabilityResult::taken();
        }

        return $this->complete($domains, $results);
    }
}
