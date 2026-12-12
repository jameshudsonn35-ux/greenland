<?php

namespace Database\Seeders;

use App\Models\NumberService;
use Illuminate\Database\Seeder;

class NumberServiceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('numbers.services', []) as $sortOrder => $service) {
            $numberService = NumberService::query()->firstOrNew(['slug' => $service['slug']]);
            $isNewService = ! $numberService->exists;

            $numberService->fill([
                'name' => $service['name'],
                'description' => $service['description'],
            ]);

            if ($isNewService) {
                $numberService->fill([
                    'is_active' => true,
                    'is_restricted' => false,
                    'sort_order' => $sortOrder,
                ]);
            }

            $numberService->save();
        }
    }
}
