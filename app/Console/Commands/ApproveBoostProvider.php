<?php

namespace App\Console\Commands;

use App\Models\Provider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ApproveBoostProvider extends Command
{
    protected $signature = 'boost:approve-provider {provider : Provider slug} {--note= : Reference written resale permission and platform review (at least 10 characters)}';

    protected $description = 'Record written resale permission and policy review for a social engagement provider';

    public function handle(): int
    {
        $slug = (string) $this->argument('provider');
        $note = trim((string) $this->option('note'));

        if (mb_strlen($note) < 10) {
            $this->error('Provide a reference to written resale permission and platform review with --note (at least 10 characters).');

            return self::FAILURE;
        }

        $provider = Provider::query()->where('slug', $slug)->first();
        $capability = $provider
            ? DB::table('provider_capabilities')
                ->where('provider_id', $provider->getKey())
                ->where('capability', (string) config('boost.capability', 'social_engagement'))
                ->where('country_code', '*')
                ->where('is_enabled', true)
                ->first()
            : null;

        if ($provider === null || ! $provider->is_enabled || blank($provider->adapter_class) || $capability === null) {
            $this->error("'{$slug}' is not an enabled provider with the social engagement capability.");

            return self::FAILURE;
        }

        if ($provider->commercial_approved_at !== null) {
            $this->warn("'{$slug}' already has recorded commercial approval.");

            return self::SUCCESS;
        }

        $provider->forceFill(['commercial_approved_at' => now()])->save();

        activity('boost')->withProperties(['provider' => $slug, 'note' => $note])->log('provider.commercial_approval_recorded');

        $this->info("'{$slug}' is recorded as commercially approved. Configure and verify credentials, select it as default, and test mappings before opening orders.");

        return self::SUCCESS;
    }
}
