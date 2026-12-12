<?php

namespace App\Console\Commands;

use App\Models\Provider;
use App\Models\ProviderCapability;
use App\Services\Providers\Domains\DomainAvailabilityManager;
use Illuminate\Console\Command;

class SetDefaultDomainProvider extends Command
{
    protected $signature = 'domains:set-default-provider {provider : Provider slug} {--reason= : Why you are switching (at least 10 characters)}';

    protected $description = 'Change the default provider for domain availability checks.';

    public function handle(DomainAvailabilityManager $manager): int
    {
        $slug = (string) $this->argument('provider');
        $reason = trim((string) $this->option('reason'));

        if (mb_strlen($reason) < 10) {
            $this->error('Provide --reason="..." with at least 10 characters. It is recorded in the provider audit log.');

            return self::FAILURE;
        }

        $provider = Provider::query()->where('slug', $slug)->first();
        $capability = $provider
            ? ProviderCapability::query()
                ->where('provider_id', $provider->getKey())
                ->where('capability', 'domain_registration')
                ->where('country_code', '*')
                ->first()
            : null;

        if ($provider === null || $capability === null || ! $capability->is_enabled || ! $provider->isUsable()) {
            $this->error("'{$slug}' is not enabled and usable for domain availability.");

            return self::FAILURE;
        }

        if (! $manager->isConfigured($provider)) {
            $this->error("'{$slug}' does not have all required environment credentials configured.");

            return self::FAILURE;
        }

        $override = trim((string) config('domains.provider_slug', ''));

        if ($override !== '' && $override !== $slug) {
            $this->error("DOMAIN_PROVIDER_SLUG is set to '{$override}'. Clear or update it before switching the database default.");

            return self::FAILURE;
        }

        $capability->makeDefault(null, $reason);
        $this->info("'{$slug}' is now the default domain availability provider.");

        return self::SUCCESS;
    }
}
