<?php

declare(strict_types=1);

namespace App\Services\Gifts;

use App\Models\City;
use App\Models\Country;
use App\Models\Gift;
use App\Models\State;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use RuntimeException;

final class GiftLocationCatalog
{
    private ?bool $hasCheckoutCountries = null;

    /**
     * @return Collection<int, array{code: string, name: string}>
     */
    public function countries(Gift $gift): Collection
    {
        if ($this->checkoutCountriesExist()) {
            $query = Country::query()
                ->active()
                ->where('allow_checkout', true);

            if (! empty($gift->delivery_countries)) {
                $query->whereIn('iso2', array_map('strtoupper', $gift->delivery_countries));
            }

            return $query
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['iso2', 'name'])
                ->map(fn (Country $country): array => [
                    'code' => strtoupper((string) $country->iso2),
                    'name' => (string) $country->name,
                ])
                ->values();
        }

        $blockedCountryCodes = Country::query()
            ->where(fn (Builder $query): Builder => $query
                ->where('is_active', false)
                ->orWhere('risk_level', 'blocked'))
            ->pluck('iso2')
            ->map(fn (mixed $code): string => strtoupper((string) $code))
            ->all();
        $giftCountryCodes = array_map('strtoupper', $gift->delivery_countries ?? []);
        $countries = [];

        foreach ($this->readJsonRows('countries.json') as $row) {
            if (! is_array($row)) {
                continue;
            }

            $code = strtoupper(trim((string) ($row['iso2'] ?? '')));
            $name = trim((string) ($row['name'] ?? ''));

            if (strlen($code) !== 2
                || $name === ''
                || in_array($code, $blockedCountryCodes, true)
                || ($giftCountryCodes !== [] && ! in_array($code, $giftCountryCodes, true))) {
                continue;
            }

            $countries[] = ['code' => $code, 'name' => $name];
        }

        return collect($countries)->sortBy('name')->values();
    }

    /**
     * @return list<mixed>
     */
    public function countryRules(Gift $gift): array
    {
        if (! $this->checkoutCountriesExist()) {
            return [Rule::in($this->countries($gift)->pluck('code')->all())];
        }

        return [
            Rule::exists('countries', 'iso2')->where(function (QueryBuilder $query) use ($gift): void {
                $query->where('is_active', true)
                    ->where('allow_checkout', true)
                    ->where('risk_level', '!=', 'blocked');

                if (! empty($gift->delivery_countries)) {
                    $query->whereIn('iso2', array_map('strtoupper', $gift->delivery_countries));
                }
            }),
        ];
    }

    /**
     * @return Collection<int, array{id: string, name: string}>
     */
    public function states(string $countryCode): Collection
    {
        $countryCode = strtoupper(trim($countryCode));

        if (strlen($countryCode) !== 2) {
            return collect();
        }

        $states = State::query()
            ->where('country_code', $countryCode)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['source_id', 'name'])
            ->map(fn (State $state): array => [
                'id' => (string) $state->source_id,
                'name' => (string) $state->name,
            ])
            ->values();

        if ($states->isNotEmpty()) {
            return $states;
        }

        $inactiveStateIds = State::query()
            ->where('country_code', $countryCode)
            ->where('is_active', false)
            ->pluck('source_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();
        $fallbackStates = [];

        foreach ($this->readJsonRows('states.json') as $row) {
            if (! is_array($row)) {
                continue;
            }

            $id = (string) ($row['source_id'] ?? '');
            $name = trim((string) ($row['name'] ?? ''));

            if (strtoupper((string) ($row['country_code'] ?? '')) !== $countryCode
                || ! ctype_digit($id)
                || $name === ''
                || in_array($id, $inactiveStateIds, true)) {
                continue;
            }

            $fallbackStates[] = ['id' => $id, 'name' => $name];
        }

        return collect($fallbackStates)->sortBy('name')->values();
    }

    /**
     * @return Collection<int, array{id: string, name: string}>
     */
    public function cities(string $countryCode, string $stateId): Collection
    {
        $countryCode = strtoupper(trim($countryCode));
        $stateId = trim($stateId);

        if (strlen($countryCode) !== 2 || ! ctype_digit($stateId)) {
            return collect();
        }

        $state = State::query()
            ->where('country_code', $countryCode)
            ->where('source_id', (int) $stateId)
            ->where('is_active', true)
            ->first(['id']);

        if ($state !== null) {
            $cities = City::query()
                ->where('country_code', $countryCode)
                ->where('state_id', $state->getKey())
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['source_id', 'name'])
                ->map(fn (City $city): array => [
                    'id' => (string) $city->source_id,
                    'name' => (string) $city->name,
                ])
                ->values();

            if ($cities->isNotEmpty()) {
                return $cities;
            }

            $inactiveCityIds = City::query()
                ->where('country_code', $countryCode)
                ->where('state_id', $state->getKey())
                ->where('is_active', false)
                ->pluck('source_id')
                ->map(fn (mixed $id): string => (string) $id)
                ->all();
        } else {
            $inactiveCityIds = [];
        }

        return $this->fallbackCities($countryCode, $stateId, $inactiveCityIds);
    }

    /**
     * @return array{id: string, name: string}|null
     */
    public function state(string $countryCode, string $stateId): ?array
    {
        return $this->states($countryCode)->first(
            fn (array $state): bool => $state['id'] === trim($stateId),
        );
    }

    /**
     * @return array{id: string, name: string}|null
     */
    public function city(string $countryCode, string $stateId, string $cityId): ?array
    {
        return $this->cities($countryCode, $stateId)->first(
            fn (array $city): bool => $city['id'] === trim($cityId),
        );
    }

    private function checkoutCountriesExist(): bool
    {
        return $this->hasCheckoutCountries ??= Country::query()
            ->active()
            ->where('allow_checkout', true)
            ->exists();
    }

    /**
     * @param  list<string>  $inactiveCityIds
     * @return Collection<int, array{id: string, name: string}>
     */
    private function fallbackCities(string $countryCode, string $stateId, array $inactiveCityIds): Collection
    {
        $path = $this->geoPath('cities/'.$countryCode.'.ndjson');

        if (! is_file($path)) {
            return collect();
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Unable to read geo fallback file [{$path}].");
        }

        $cities = [];

        try {
            while (($line = fgets($handle)) !== false) {
                $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);

                if (! is_array($row)
                    || (string) ($row['state_id'] ?? '') !== $stateId) {
                    continue;
                }

                $id = (string) ($row['source_id'] ?? '');
                $name = trim((string) ($row['name'] ?? ''));

                if (! ctype_digit($id)
                    || $name === ''
                    || in_array($id, $inactiveCityIds, true)) {
                    continue;
                }

                $cities[] = ['id' => $id, 'name' => $name];
            }
        } finally {
            fclose($handle);
        }

        return collect($cities)->sortBy('name')->values();
    }

    /**
     * @return array<int, mixed>
     */
    private function readJsonRows(string $filename): array
    {
        $path = $this->geoPath($filename);

        if (! is_file($path)) {
            throw new RuntimeException("Geo fallback file [{$path}] was not found.");
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException("Unable to read geo fallback file [{$path}].");
        }

        $rows = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($rows)) {
            throw new RuntimeException("Geo fallback file [{$path}] must contain a JSON array.");
        }

        return $rows;
    }

    private function geoPath(string $relativePath): string
    {
        $directory = trim((string) config('geo.storage_path'));

        if ($directory === '') {
            throw new RuntimeException('The geo fallback storage path is not configured.');
        }

        return rtrim($directory, '\\/').DIRECTORY_SEPARATOR
            .str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
    }
}
