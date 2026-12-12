<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use JsonMachine\Items;
use JsonMachine\JsonDecoder\ExtJsonDecoder;
use RuntimeException;
use Throwable;

class GeoSyncFiles extends Command
{
    protected $signature = 'geo:sync-files
        {--countries= : Only keep these ISO2 codes, comma separated (e.g. NG,US,GB). Default: all}
        {--skip-download : Rebuild from raw files already downloaded}
        {--no-enrich : Do not merge the extra country metadata source}';

    protected $description = 'Download country/state/city datasets and write clean JSON files (countries.json, states.json, cities/XX.ndjson, manifest.json)';

    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    public function handle(): int
    {
        $raw = config('geo.raw_path');
        $out = config('geo.storage_path');
        File::ensureDirectoryExists($raw);
        File::ensureDirectoryExists($out . '/cities');

        $only = $this->option('countries')
            ? array_values(array_filter(array_map(fn ($c) => strtoupper(trim($c)), explode(',', $this->option('countries')))))
            : [];

        $files = [
            'countries'  => $raw . '/countries.json',
            'states'     => $raw . '/states.json',
            'cities'     => $raw . '/cities.json',
            'enrichment' => $raw . '/enrichment.json',
        ];
        $usedUrls = [];

        try {
            if (! $this->option('skip-download')) {
                foreach ($files as $name => $path) {
                    if ($name === 'enrichment' && $this->option('no-enrich')) {
                        continue;
                    }
                    $this->info("Downloading {$name} ...");
                    $url = $this->download(config("geo.sources.{$name}", []), $path);
                    if ($url === null) {
                        if ($name === 'enrichment') {
                            $this->warn('Enrichment source unavailable, continuing without it.');
                            continue;
                        }
                        throw new RuntimeException("Could not download '{$name}' from any configured URL. Set GEO_URL_" . strtoupper($name) . ' in .env.');
                    }
                    $usedUrls[$name] = $url;
                }
            }

            foreach (['countries', 'states', 'cities'] as $required) {
                if (! is_file($files[$required])) {
                    throw new RuntimeException("Missing raw file: {$files[$required]}. Run without --skip-download.");
                }
            }

            $counts = [];
            $counts['countries'] = $this->buildCountries($files, $out, $only);
            $counts['states']    = $this->buildStates($files['states'], $out, $only);
            $counts['cities']    = $this->buildCities($files['cities'], $out, $only);

            $this->writeManifest($files, $usedUrls, $counts, $out, $only);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Done. Files written to ' . $out);
        $this->line("  countries: {$counts['countries']}  states: {$counts['states']}  cities: {$counts['cities']}");
        $this->line('Next: php artisan db:seed --class=GeoSeeder');

        return self::SUCCESS;
    }

    /** Try each URL in order; returns the URL that worked, or null. */
    private function download(array $urls, string $dest): ?string
    {
        foreach ($urls as $url) {
            $this->line("  trying {$url}");
            $tmp = $dest . '.' . bin2hex(random_bytes(8)) . '.part';

            try {
                $response = Http::connectTimeout(30)->timeout(900)->withOptions(['sink' => $tmp])->get($url);

            } catch (ConnectionException $e) {
                $this->warn('  failed: ' . $e->getMessage());
                $this->removeTemporaryFile($tmp);

                continue;
            }

            $successful = $response->successful();
            $status = $response->status();
            unset($response); // Close the sink before removing or consuming its file.

            if (! $successful) {
                $this->removeTemporaryFile($tmp);
                $this->warn('  HTTP ' . $status);

                continue;
            }

            if (str_ends_with(strtolower(parse_url($url, PHP_URL_PATH) ?? ''), '.gz')) {
                try {
                    $this->gunzip($tmp, $dest);
                } finally {
                    $this->removeTemporaryFile($tmp);
                }
            } else {
                if (is_file($dest) && ! unlink($dest)) {
                    throw new RuntimeException("Could not replace existing download: {$dest}");
                }

                if (! rename($tmp, $dest)) {
                    throw new RuntimeException("Could not move completed download into place: {$dest}");
                }
            }

            $this->line('  ok (' . number_format(filesize($dest) / 1048576, 1) . ' MB)');

            return $url;
        }

        return null;
    }

    private function removeTemporaryFile(string $path): void
    {
        if (is_file($path) && ! unlink($path)) {
            throw new RuntimeException("Could not remove temporary download file: {$path}");
        }
    }

    private function gunzip(string $from, string $to): void
    {
        $in = gzopen($from, 'rb');
        $out = fopen($to, 'wb');
        if (! $in || ! $out) {
            throw new RuntimeException('Could not decompress download.');
        }
        while (! gzeof($in)) {
            fwrite($out, gzread($in, 1048576));
        }
        gzclose($in);
        fclose($out);
    }

    private function readJson(string $path): array
    {
        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    private function writeJson(string $path, mixed $data): void
    {
        file_put_contents($path, json_encode($data, self::JSON_FLAGS | JSON_PRETTY_PRINT));
    }

    private function buildCountries(array $files, string $out, array $only): int
    {
        $enrich = [];
        if (is_file($files['enrichment']) && ! $this->option('no-enrich')) {
            foreach ($this->readJson($files['enrichment']) as $e) {
                if (! empty($e['cca2'])) {
                    $enrich[strtoupper($e['cca2'])] = $e;
                }
            }
        }

        $rows = [];
        foreach ($this->readJson($files['countries']) as $c) {
            $iso2 = strtoupper((string) ($c['iso2'] ?? ''));
            if (strlen($iso2) !== 2 || ($only && ! in_array($iso2, $only, true))) {
                continue;
            }
            $e = $enrich[$iso2] ?? [];
            $languages = data_get($e, 'languages');

            $rows[$iso2] = [                                  // keyed by ISO2 => duplicates collapse
                'source_id'       => isset($c['id']) ? (int) $c['id'] : null,
                'iso2'            => $iso2,
                'iso3'            => $this->nullable($c['iso3'] ?? data_get($e, 'cca3')),
                'numeric_code'    => $this->nullable($c['numeric_code'] ?? data_get($e, 'ccn3')),
                'name'            => (string) ($c['name'] ?? data_get($e, 'name.common') ?? $iso2),
                'native_name'     => $this->nullable($c['native'] ?? null),
                'official_name'   => $this->nullable(data_get($e, 'name.official')),
                'nationality'     => $this->nullable($c['nationality'] ?? null),
                'capital'         => $this->nullable($c['capital'] ?? data_get($e, 'capital.0')),
                'phone_code'      => $this->nullable($c['phone_code'] ?? $c['phonecode'] ?? null),
                'currency_code'   => $this->nullable($c['currency'] ?? null),
                'currency_name'   => $this->nullable($c['currency_name'] ?? null),
                'currency_symbol' => $this->nullable($c['currency_symbol'] ?? null),
                'tld'             => $this->nullable($c['tld'] ?? null),
                'region'          => $this->nullable($c['region'] ?? data_get($e, 'region')),
                'subregion'       => $this->nullable($c['subregion'] ?? data_get($e, 'subregion')),
                'languages'       => is_array($languages) ? $languages : null,
                'timezones'       => $this->timezones($c['timezones'] ?? null),
                'translations'    => is_array($c['translations'] ?? null) ? $c['translations'] : null,
                'borders'         => is_array(data_get($e, 'borders')) ? data_get($e, 'borders') : null,
                'latitude'        => $this->coord($c['latitude'] ?? data_get($e, 'latlng.0')),
                'longitude'       => $this->coord($c['longitude'] ?? data_get($e, 'latlng.1')),
                'independent'     => isset($e['independent']) ? (bool) $e['independent'] : null,
                'un_member'       => isset($e['unMember']) ? (bool) $e['unMember'] : null,
                'population'      => isset($e['population']) ? (int) $e['population'] : null,
                'area_km2'        => isset($e['area']) ? (float) $e['area'] : null,
                'emoji'           => $this->nullable($c['emoji'] ?? data_get($e, 'flag')),
            ];
        }

        ksort($rows);
        $this->writeJson($out . '/countries.json', array_values($rows));

        return count($rows);
    }

    private function buildStates(string $path, string $out, array $only): int
    {
        $rows = [];
        foreach ($this->readJson($path) as $s) {
            $cc = strtoupper((string) ($s['country_code'] ?? ''));
            if (! isset($s['id']) || strlen($cc) !== 2 || ($only && ! in_array($cc, $only, true))) {
                continue;
            }
            $rows[(int) $s['id']] = [
                'source_id'    => (int) $s['id'],
                'country_code' => $cc,
                'name'         => (string) $s['name'],
                'state_code'   => $this->nullable($s['state_code'] ?? $s['iso2'] ?? null),
                'type'         => $this->nullable($s['type'] ?? null),
                'latitude'     => $this->coord($s['latitude'] ?? null),
                'longitude'    => $this->coord($s['longitude'] ?? null),
            ];
        }

        $this->writeJson($out . '/states.json', array_values($rows));

        return count($rows);
    }

    /** Streams the big cities file into one NDJSON file per country (constant memory). */
    private function buildCities(string $path, string $out, array $only): int
    {
        $dir = $out . '/cities';
        if (! $only) {
            foreach (glob($dir . '/*.ndjson') ?: [] as $old) {
                unlink($old); // full rebuild: remove stale files
            }
        }

        $handles = [];
        $seen = [];
        $count = 0;

        foreach (Items::fromFile($path, ['decoder' => new ExtJsonDecoder(true)]) as $c) {
            $cc = strtoupper((string) ($c['country_code'] ?? ''));
            $id = $c['id'] ?? null;
            if ($id === null || strlen($cc) !== 2 || isset($seen[$id]) || ($only && ! in_array($cc, $only, true))) {
                continue;
            }
            $seen[$id] = true;

            if (! isset($handles[$cc])) {
                $handles[$cc] = fopen($dir . "/{$cc}.ndjson", 'wb');
            }

            fwrite($handles[$cc], json_encode([
                'source_id'    => (int) $id,
                'state_id'     => isset($c['state_id']) ? (int) $c['state_id'] : null,
                'country_code' => $cc,
                'name'         => (string) $c['name'],
                'latitude'     => $this->coord($c['latitude'] ?? null),
                'longitude'    => $this->coord($c['longitude'] ?? null),
            ], self::JSON_FLAGS) . "\n");
            $count++;
        }

        foreach ($handles as $h) {
            fclose($h);
        }

        return $count;
    }

    private function writeManifest(array $files, array $urls, array $counts, string $out, array $only): void
    {
        $sources = [];
        foreach ($files as $name => $path) {
            if (is_file($path)) {
                $sources[$name] = [
                    'url'    => $urls[$name] ?? 'previously downloaded',
                    'bytes'  => filesize($path),
                    'sha256' => hash_file('sha256', $path),
                ];
            }
        }

        $this->writeJson($out . '/manifest.json', [
            'generated_at' => now()->toIso8601String(),
            'filter'       => $only ?: 'all countries',
            'counts'       => $counts,
            'sources'      => $sources,
            'attribution'  => config('geo.attribution'),
        ]);
    }

    private function nullable(mixed $v): ?string
    {
        $v = is_scalar($v) ? trim((string) $v) : '';

        return $v === '' ? null : $v;
    }

    private function coord(mixed $v): ?float
    {
        return is_numeric($v) ? round((float) $v, 7) : null;
    }

    private function timezones(mixed $tz): ?array
    {
        if (! is_array($tz)) {
            return null;
        }
        // dr5hn gives objects like {zoneName, gmtOffset, tzName}; mledoze gives plain strings.
        $names = array_values(array_filter(array_map(
            fn ($t) => is_array($t) ? ($t['zoneName'] ?? null) : (is_string($t) ? $t : null),
            $tz
        )));

        return $names ?: null;
    }
}