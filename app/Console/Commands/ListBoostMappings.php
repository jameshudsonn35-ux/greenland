<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ListBoostMappings extends Command
{
    protected $signature = 'boost:mappings {--provider= : Provider slug} {--draft : Only mappings not yet published} {--live : Only published and active} {--search= : Text in the provider service name} {--limit=40}';

    protected $description = 'List provider service mappings for review';

    public function handle(): int
    {
        $search = trim((string) $this->option('search'));

        $rows = DB::table('provider_service_mappings as m')
            ->join('providers as p', 'p.id', '=', 'm.provider_id')
            ->leftJoin('boost_services as bs', 'bs.id', '=', 'm.boost_service_id')
            ->where('m.capability', (string) config('boost.capability', 'social_engagement'))
            ->when($this->option('provider'), fn ($q, $slug) => $q->where('p.slug', $slug))
            ->when($this->option('draft'), fn ($q) => $q->whereNull('m.boost_service_id'))
            ->when($this->option('live'), fn ($q) => $q->where('m.is_active', true)->where('bs.status', 'active'))
            ->when($search !== '', fn ($q) => $q->whereRaw("LOWER(m.provider_service_name) LIKE ? ESCAPE '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)).'%']))
            ->orderBy('p.slug')->orderBy('m.id')
            ->limit(max(1, min(500, (int) $this->option('limit'))))
            ->get(['m.id', 'p.slug', 'm.provider_product_code', 'm.provider_service_name', 'm.platform', 'm.service_type', 'm.provider_cost', 'm.currency_code',
                'm.min_quantity', 'm.max_quantity', 'm.policy_status', 'm.test_status', 'm.is_active', 'm.boost_service_id', 'bs.status as service_status']);

        if ($rows->isEmpty()) {
            $this->warn('No mappings found. Run boost:sync-catalog first.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Provider', 'Code', 'Name', 'Platform', 'Type', 'Cost / 1,000', 'Qty range', 'Policy', 'Test', 'Active', 'Boost service'],
            $rows->map(fn ($m) => [
                $m->id, $m->slug, $m->provider_product_code, Str::limit((string) $m->provider_service_name, 38), $m->platform ?: '-', $m->service_type ?: '-',
                $m->currency_code.' '.(float) $m->provider_cost, number_format((int) $m->min_quantity).' - '.number_format((int) $m->max_quantity),
                $m->policy_status, $m->test_status, $m->is_active ? 'yes' : 'no', $m->boost_service_id ? '#'.$m->boost_service_id.' ('.$m->service_status.')' : '-',
            ])->all()
        );

        return self::SUCCESS;
    }
}
