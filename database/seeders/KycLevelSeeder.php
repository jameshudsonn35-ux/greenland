<?php

namespace Database\Seeders;

use App\Models\KycLevel;
use Illuminate\Database\Seeder;

class KycLevelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        KycLevel::query()->firstOrCreate(
            ['level' => 1],
            [
                'name' => 'Marketplace identity verification',
                'description' => 'Identity verification for personal accounts and business seller onboarding.',
                'requirements' => ['identity_document', 'selfie'],
                'provider' => 'toden',
                'limit_currency' => 'USD',
                'manual_fallback_enabled' => true,
                'is_active' => true,
            ],
        );
    }
}
