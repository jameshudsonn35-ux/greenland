<?php

namespace App\Console\Commands;

use App\Services\Boost\BoostPublisher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PublishBoostMapping extends Command
{
    protected $signature = 'boost:publish {mapping : Mapping id from boost:mappings} {--platform= : Platform code} {--type= : Service type, e.g. followers} {--title= : Customer-facing title} {--margin= : Margin percent (default from settings)} {--priority= : Lower runs first} {--guarantee= : Refill guarantee in days}';

    protected $description = 'Turn a draft mapping into a priced draft Boost service. It still needs a test and go-live.';

    public function handle(BoostPublisher $publisher): int
    {
        $id = (int) $this->argument('mapping');
        $m = DB::table('provider_service_mappings')->where('id', $id)->first();

        if ($m === null) {
            $this->error("No mapping with id {$id}.");

            return self::FAILURE;
        }

        $platform = (string) ($this->option('platform') ?: $m->platform);
        $type = (string) ($this->option('type') ?: $m->service_type);

        if ($platform === '' || $type === '') {
            $this->error('The automatic guess was empty. Pass --platform and --type.');

            return self::FAILURE;
        }

        try {
            $result = $publisher->publish(
                $id, $platform, $type, (string) ($this->option('title') ?: $m->provider_service_name),
                $this->option('margin') !== null ? (string) $this->option('margin') : null,
                $this->option('priority') !== null ? (int) $this->option('priority') : null,
                $this->option('guarantee') !== null ? (int) $this->option('guarantee') : null,
            );
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Published as draft Boost service #{$result['service_id']} at {$result['price']} per unit ({$result['margin']}% margin).");
        $this->line("Next: place a small real order, then: php artisan boost:test {$id} pass --note=\"what you tested\"");
        $this->line("Then:     php artisan boost:go-live {$id} --note=\"why it is approved\"");
        $this->comment('Tip: use --title for a clean customer-facing title instead of the provider\'s name.');

        return self::SUCCESS;
    }
}
