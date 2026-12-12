<?php

use App\Services\Marketplace\MarketplaceCatalog;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

it('reuses category counts and platform options on subsequent renders', function (): void {
    Cache::flush();
    $catalog = app(MarketplaceCatalog::class);
    $catalog->categoryTree();
    $catalog->platforms(null);

    $catalogQueries = [];
    DB::listen(static function (QueryExecuted $query) use (&$catalogQueries): void {
        if (str_contains($query->sql, 'categories') || str_contains($query->sql, 'products')) {
            $catalogQueries[] = $query->sql;
        }
    });

    $catalog->categoryTree();
    $catalog->platforms(null);

    expect($catalogQueries)->toBe([]);
});
