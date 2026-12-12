<?php

namespace App\Services\Providers\Domains\Adapters;

use App\Services\Providers\Domains\Data\DomainAvailabilityResult;

final class OpenSrsRegistrarAdapter extends AbstractDomainRegistrarAdapter
{
    public function requiredCredentials(): array
    {
        return ['username', 'api_key'];
    }

    public function checkAvailability(array $domains): array
    {
        $username = $this->credential('username');
        $apiKey = $this->credential('api_key');
        $endpoint = (string) config('domains.providers.opensrs.endpoint', 'https://rr-n1-tor.opensrs.net:55443');

        if (! str_starts_with($endpoint, 'https://')) {
            throw $this->failure('invalid_provider_endpoint');
        }

        $results = [];

        foreach ($domains as $domain) {
            $xml = $this->envelope($domain);
            $signature = md5(md5($xml.$apiKey).$apiKey);
            $response = $this->send(fn () => $this->http()
                ->withHeaders([
                    'Content-Type' => 'text/xml',
                    'X-Username' => $username,
                    'X-Signature' => $signature,
                ])
                ->withBody($xml, 'text/xml')
                ->post($endpoint));

            $previousErrorMode = libxml_use_internal_errors(true);
            $document = simplexml_load_string($response->body(), \SimpleXMLElement::class, LIBXML_NONET);
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);

            $codes = $document === false
                ? false
                : $document->xpath('//body/data_block/dt_assoc/item[@key="response_code"]');

            if ($codes === false || count($codes) !== 1) {
                throw $this->failure('invalid_provider_response');
            }

            $code = (int) $codes[0];
            $results[$domain] = match ($code) {
                210 => DomainAvailabilityResult::available(),
                211 => DomainAvailabilityResult::taken(),
                default => throw $this->failure('provider_api_error'),
            };
        }

        return $this->complete($domains, $results);
    }

    private function envelope(string $domain): string
    {
        $escapedDomain = htmlspecialchars($domain, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<OPS_envelope><header><version>0.9</version></header><body><data_block><dt_assoc>'
            .'<item key="protocol">XCP</item><item key="action">LOOKUP</item><item key="object">DOMAIN</item>'
            .'<item key="attributes"><dt_assoc><item key="domain">'.$escapedDomain.'</item></dt_assoc></item>'
            .'</dt_assoc></data_block></body></OPS_envelope>';
    }
}
