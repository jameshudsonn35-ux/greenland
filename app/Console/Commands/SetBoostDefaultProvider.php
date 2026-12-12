<?php

namespace App\Console\Commands;

use App\Models\Provider;
use App\Services\Boost\BoostProviderException;
use App\Services\Boost\BoostProviderManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SetBoostDefaultProvider extends Command
{
    protected $signature = 'boost:set-default {provider : Provider slug} {--note= : Why you are switching (at least 10 characters)}';

    protected $description = 'Make a provider the default for new engagement orders. It must be configured and must answer a balance check.';

    public function handle(BoostProviderManager $manager): int
    {
        $slug = (string) $this->argument('provider');
        $note = trim((string) $this->option('note'));

        if (mb_strlen($note) < 10) {
            $this->error('Give --note="..." of at least 10 characters. It goes in the audit log.');

            return self::FAILURE;
        }

        $capability = (string) config('boost.capability', 'social_engagement');
        $provider = Provider::query()->where('slug', $slug)->first();
        $row = $provider ? DB::table('provider_capabilities')->where('provider_id', $provider->getKey())->where('capability', $capability)->where('country_code', '*')->first() : null;

        if (! $provider || ! $row || ! $provider->isUsable() || $provider->commercial_approved_at === null
            || ! $row->is_enabled || blank($provider->adapter_class) || ! $manager->isConfigured($slug)) {
            $this->error("'{$slug}' is not ready: it must be commercially approved and usable, have the engagement capability enabled and have its BOOST_* keys configured.");

            return self::FAILURE;
        }

        try {
            $manager->provider($slug)->balance();
        } catch (BoostProviderException $e) {
            $this->error('The provider did not answer a balance check ('.$e->kind.'). Nothing was changed.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($provider, $capability): void {
            DB::table('provider_capabilities')->where('capability', $capability)->where('country_code', '*')
                ->where('provider_id', '!=', $provider->getKey())->where('is_default', true)->update(['is_default' => false, 'default_slot' => null]);
            DB::table('provider_capabilities')->where('provider_id', $provider->getKey())->where('capability', $capability)->where('country_code', '*')
                ->update(['is_default' => true, 'default_slot' => $capability.':*']);
        });

        activity('boost')->withProperties(['provider' => $slug, 'note' => $note])->log('provider.default_changed');
        $this->info("'{$slug}' is now the default. New orders go there first. Orders already submitted stay with the provider they were sent to.");

        return self::SUCCESS;
    }
}