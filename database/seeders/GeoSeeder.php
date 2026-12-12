<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Safe to run repeatedly: rows are matched on a natural key (iso2 / source_id) and updated, never duplicated.
 * Admin-controlled columns (is_active, allow_*, risk_level, launch_status ...) are never overwritten on update.
 */
class GeoSeeder extends Seeder
{
    public function run(): void
    {
        $dir = config('geo.storage_path');

        if (! is_file($dir . '/manifest.json')) {
            throw new RuntimeException('Geo files not found. Run: php artisan geo:sync-files');
        }

        $this->seedCountries($dir);
        $this->seedStates($dir);
        $this->seedCities($dir);
    }

    private function seedCountries(string $dir): void
    {
        $rows = $this->readJson($dir . '/countries.json');
        $flagPattern = config('geo.flag_url');
        $created = $updated = 0;

        DB::transaction(function () use ($rows, $flagPattern, &$created, &$updated) {
            foreach ($rows as $r) {
                $emoji = Arr::pull($r, 'emoji');

                // Source-owned columns only. Admin switches are untouched on update.
                $country = Country::updateOrCreate(['iso2' => $r['iso2']], Arr::except($r, ['iso2']));

                if ($country->wasRecentlyCreated) {
                    // Media is set once at creation so an admin can later replace the logo without it being reset.
                    $country->update([
                        'media_type' => 'image',
                        'image'      => str_replace('{iso2}', strtolower($country->iso2), $flagPattern),
                        'image_alt'  => $country->name . ' flag',
                        'glyph'      => $emoji ? mb_substr($emoji, 0, 8) : null,
                    ]);
                    $created++;
                } else {
                    $updated++;
                }
            }
        });

        $this->command?->info("Countries: {$created} created, {$updated} updated.");
    }

    private function seedStates(string $dir): void
    {
        $rows = $this->readJson($dir . '/states.json');
        $countryIds = Country::pluck('id', 'iso2')->all();
        $created = $updated = $skipped = 0;

        DB::transaction(function () use ($rows, $countryIds, &$created, &$updated, &$skipped) {
            foreach ($rows as $r) {
                $countryId = $countryIds[$r['country_code']] ?? null;
                if (! $countryId) {
                    $skipped++;
                    continue;
                }

                $state = State::updateOrCreate(
                    ['source_id' => $r['source_id']],
                    [
                        'country_id'   => $countryId,
                        'country_code' => $r['country_code'],
                        'name'         => $r['name'],
                        'state_code'   => $r['state_code'],
                        'type'         => $r['type'],
                        'latitude'     => $r['latitude'],
                        'longitude'    => $r['longitude'],
                    ]
                );

                $state->wasRecentlyCreated ? $created++ : $updated++;
            }
        });

        $this->command?->info("States: {$created} created, {$updated} updated, {$skipped} skipped (unknown country).");
    }

    private function seedCities(string $dir): void
    {
        $wanted = $this->citiesWanted();
        $countryIds = Country::pluck('id', 'iso2')->all();
        $total = 0;

        foreach (glob($dir . '/cities/*.ndjson') ?: [] as $file) {
            $iso2 = basename($file, '.ndjson');

            if ($wanted !== null && ! in_array($iso2, $wanted, true)) {
                continue;
            }
            $countryId = $countryIds[$iso2] ?? null;
            if (! $countryId) {
                continue;
            }

            $stateMap = State::where('country_id', $countryId)->pluck('id', 'source_id')->all();
            $batch = [];
            $count = 0;
            $now = now()->toDateTimeString();

            $handle = fopen($file, 'rb');
            while (($line = fgets($handle)) !== false) {
                $r = json_decode(trim($line), true);
                if (! is_array($r) || ! isset($r['source_id'])) {
                    continue;
                }

                $batch[$r['source_id']] = [                 // keyed by source_id => no duplicates inside a batch
                    'source_id'    => $r['source_id'],
                    'country_id'   => $countryId,
                    'state_id'     => $stateMap[$r['state_id'] ?? 0] ?? null,
                    'country_code' => $iso2,
                    'name'         => $r['name'],
                    'latitude'     => $r['latitude'],
                    'longitude'    => $r['longitude'],
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];

                if (count($batch) >= 1000) {
                    $count += $this->flush($batch);
                    $batch = [];
                }
            }
            fclose($handle);

            if ($batch) {
                $count += $this->flush($batch);
            }

            $total += $count;
            $this->command?->line("  {$iso2}: {$count} cities");
        }

        $this->command?->info("Cities processed: {$total} (inserted or updated, never duplicated).");
    }

    /** Insert new rows / update existing rows matched on the unique source_id. is_active is not touched. */
    private function flush(array $batch): int
    {
        $rows = array_values($batch);
        City::upsert(
            $rows,
            ['source_id'],
            ['country_id', 'state_id', 'country_code', 'name', 'latitude', 'longitude', 'updated_at']
        );

        return count($rows);
    }

    /** null = all countries; otherwise a list of ISO2 codes from GEO_SEED_CITIES_FOR. */
    private function citiesWanted(): ?array
    {
        $setting = trim((string) config('geo.seed_cities_for', 'all'));
        if ($setting === '' || strtolower($setting) === 'all') {
            return null;
        }

        return array_values(array_filter(array_map(fn ($c) => strtoupper(trim($c)), explode(',', $setting))));
    }

    private function readJson(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException("Missing {$path}. Run: php artisan geo:sync-files");
        }

        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }
}