<?php

namespace App\Services\Boost;

use App\Enums\SocialMediaServiceType;
use App\Support\Boost\ServiceTypeMeta;
use App\Support\Marketplace\MoneyMath;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** The staff workflow: publish a mapping as a Boost service, test it, then set it live or pause it. */
final class BoostPublisher
{
    /** @return array{service_id: int, price: string, margin: string} */
    public function publish(int $mappingId, string $platformCode, string $type, string $title, ?string $margin = null, ?int $priority = null, ?int $guaranteeDays = null): array
    {
        $title = trim(strip_tags($title));

        if (mb_strlen($title) < 3 || mb_strlen($title) > 120) {
            throw new InvalidArgumentException('The title must be 3 to 120 characters.');
        }

        $enum = SocialMediaServiceType::tryFrom($type) ?? throw new InvalidArgumentException("Unknown service type: {$type}.");
        $platform = DB::table('social_media_platforms')->where('code', $platformCode)->where('is_active', true)->first()
            ?? throw new InvalidArgumentException("Unknown or inactive platform: {$platformCode}.");
        $mapping = $this->mapping($mappingId);

        if ($mapping->boost_service_id !== null) {
            throw new InvalidArgumentException('This mapping is already published.');
        }

        $margin = $margin ?? (string) setting('boost.margin_percent', 25);
        $marginValue = MoneyMath::tryDecimal($margin);

        if ($marginValue === null || $marginValue->isGreaterThan('500')) {
            throw new InvalidArgumentException('The margin must be a number from 0 to 500.');
        }

        $unit = BoostPricing::unitPrice(MoneyMath::normalize($mapping->provider_cost), (int) $mapping->cost_per_units, $margin);
        $label = ServiceTypeMeta::for($enum->value)['label'];
        $guarantee = $mapping->refill_supported ? $guaranteeDays : null;

        $serviceId = DB::transaction(function () use ($mapping, $platform, $enum, $title, $unit, $margin, $label, $guarantee, $priority, $platformCode) {
            $id = (int) DB::table('boost_services')->insertGetId([
                'platform_id' => $platform->id,
                'service_type' => $enum->value,
                'title' => $title,
                'summary' => "{$label} for {$platform->name}",
                'description' => 'Delivered by our fulfilment partner. Delivery times are estimates and results are not guaranteed to look organic.',
                'media_type' => $platform->media_type === 'image' ? 'image' : 'none',
                'image' => $platform->media_type === 'image' ? $platform->image : null,
                'image_alt' => $platform->name,
                'unit_price' => $unit,
                'currency_code' => strtoupper($mapping->currency_code),
                'min_quantity' => max(1, (int) ($mapping->min_quantity ?? 1)),
                'max_quantity' => $mapping->max_quantity,
                'delivery_estimate' => null,
                'refill_supported' => (bool) $mapping->refill_supported, 'cancel_supported' => (bool) $mapping->cancel_supported,
                'guarantee_days' => $guarantee, 'quality_notes' => null,
                'meta' => json_encode(['margin_percent' => $margin, 'mapping_id' => (int) $mapping->id], JSON_THROW_ON_ERROR),
                'is_featured' => false,
                'sort_order' => 0,
                'status' => 'draft',
                'published_at' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);

            DB::table('provider_service_mappings')->where('id', $mapping->id)->update(array_filter([
                'boost_service_id' => $id, 'platform' => $platformCode, 'service_type' => $enum->value, 'policy_status' => 'approved',
                'is_active' => true, 'priority' => $priority, 'updated_at' => now(),
            ], fn ($v) => $v !== null));

            return $id;
        });

        activity('boost')->withProperties(['mapping_id' => $mappingId, 'boost_service_id' => $serviceId, 'margin' => $margin])->log('mapping.published');

        return ['service_id' => $serviceId, 'price' => $unit, 'margin' => $margin];
    }

    public function markTested(int $mappingId, bool $passed, string $note): void
    {
        $this->mapping($mappingId);
        $this->assertNote($note);

        DB::table('provider_service_mappings')->where('id', $mappingId)->update(['test_status' => $passed ? 'passed' : 'failed', 'updated_at' => now()]);
        activity('boost')->withProperties(['mapping_id' => $mappingId, 'note' => $note])->log($passed ? 'mapping.test_passed' : 'mapping.test_failed');
    }

    public function goLive(int $mappingId, string $note): int
    {
        $m = $this->mapping($mappingId);
        $this->assertNote($note);

        if ($m->boost_service_id === null || ! $m->is_active || $m->policy_status !== 'approved' || $m->test_status !== 'passed') {
            throw new InvalidArgumentException('The mapping must be published, active, approved and marked as tested before it can go live.');
        }

        if (! DB::table('providers')
            ->where('id', $m->provider_id)
            ->where('is_enabled', true)
            ->whereNull('deleted_at')
            ->whereNotNull('commercial_approved_at')
            ->exists()) {
            throw new InvalidArgumentException('The provider must have documented commercial approval before this mapping can go live.');
        }

        $service = DB::table('boost_services')->where('id', $m->boost_service_id)->first(['unit_price', 'currency_code']);

        if ($service === null || strtoupper((string) $service->currency_code) !== strtoupper((string) $m->currency_code)
            || BoostPricing::belowCost(MoneyMath::normalize($service->unit_price), MoneyMath::normalize($m->provider_cost), (int) $m->cost_per_units)) {
            throw new InvalidArgumentException('The selling price is below the provider cost, or the currencies differ. Fix the price first.');
        }

        DB::table('boost_services')->where('id', $m->boost_service_id)->update([
            'status' => 'active',
            'published_at' => DB::raw('coalesce(published_at, current_timestamp)'),
            'updated_at' => now(),
        ]);
        activity('boost')->withProperties(['mapping_id' => $mappingId, 'note' => $note])->log('mapping.live');

        return (int) $m->boost_service_id;
    }

    public function pause(int $mappingId, string $note): void
    {
        $m = $this->mapping($mappingId);
        $this->assertNote($note);

        if ($m->boost_service_id === null) {
            throw new InvalidArgumentException('This mapping has no Boost service.');
        }

        DB::table('boost_services')->where('id', $m->boost_service_id)->update(['status' => 'paused', 'updated_at' => now()]);
        activity('boost')->withProperties(['mapping_id' => $mappingId, 'note' => $note])->log('mapping.paused');
    }

    private function mapping(int $id): object
    {
        return DB::table('provider_service_mappings')->where('id', $id)->where('capability', (string) config('boost.capability', 'social_engagement'))->first()
            ?? throw new InvalidArgumentException("No engagement mapping with id {$id}.");
    }

    private function assertNote(string $note): void
    {
        if (mb_strlen(trim($note)) < 10) {
            throw new InvalidArgumentException('Give a note of at least 10 characters for the audit log.');
        }
    }
}
