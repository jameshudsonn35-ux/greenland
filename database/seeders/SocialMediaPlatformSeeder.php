<?php

namespace Database\Seeders;

use App\Enums\ServiceType;
use App\Support\Marketplace\ArtworkGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Social platforms plus the root marketplace category for boosting.
 * Image media when public/images/social/{code}.* exists, otherwise an icon.
 * Idempotent: it never overwrites admin edits. A platform that has only an icon gets its image once the file appears.
 * It seeds NO services: those come from the provider catalogue import.
 */
class SocialMediaPlatformSeeder extends Seeder
{
    private const CATEGORY_SLUG = 'social-media-boosting'; 

    private const SERVICE_TYPES = ['social_engagement', 'social_media', 'social', 'social_media_marketing', 'marketing'];

    /** @var array<string, list<string>> */
    private array $columns = [];

    public function run(): void
    {
        $created = 0;
        $images = 0;
        $icons = [];

        foreach ((array) require database_path('seeders/data/social-platforms.php') as $p) {
            $media = $this->media($p);
            $existing = DB::table('social_media_platforms')->where('code', $p['code'])->first();

            if ($existing === null) {
                DB::table('social_media_platforms')->insert([
                    'code' => $p['code'], 'name' => $p['name'], 'slug' => $p['code'], 'website_url' => $p['website'],
                    'is_active' => true, 'sort_order' => $p['sort'], 'created_at' => now(), 'updated_at' => now(),
                ] + $media);
                $created++;
            } elseif (in_array($existing->media_type, ['icon', 'none'], true) && $media['media_type'] === 'image') {
                DB::table('social_media_platforms')->where('id', $existing->id)->update($media + ['updated_at' => now()]);
            }

            $media['media_type'] === 'image' ? $images++ : $icons[] = $p['code'];
        }

        $this->seedCategory();

        $this->command?->info("Social platforms: {$created} created, {$images} with logo images.");

        if ($icons !== []) {
            $this->command?->warn('Using icons (no image file in public/'.config('boost.images.dir', 'images/social').'): '.implode(', ', $icons));
        }
    }

    /** @return array<string, mixed> */
    private function media(array $p): array
    {
        $dir = trim((string) config('boost.images.dir', 'images/social'), '/');

        foreach ((array) config('boost.images.extensions', ['png', 'svg', 'webp', 'jpg', 'jpeg']) as $ext) {
            $relative = "{$dir}/{$p['code']}.{$ext}";

            if (is_file(public_path($relative))) {
                return ['media_type' => 'image', 'image' => $relative, 'image_alt' => $p['name'].' logo', 'icon' => null, 'glyph' => null, 'color' => $p['color']];
            }
        }

        return ['media_type' => 'icon', 'image' => null, 'image_alt' => null, 'icon' => $p['icon'], 'glyph' => null, 'color' => $p['color']];
    }

    private function seedCategory(): void
    {
        if (DB::table('categories')->where('slug', self::CATEGORY_SLUG)->exists()) {
            return;
        }

        $type = null;

        foreach (self::SERVICE_TYPES as $candidate) {
            if (ServiceType::tryFrom($candidate) !== null) {
                $type = $candidate;
                break;
            }
        }

        if ($type === null) {
            $this->command?->warn('Category skipped: ServiceType has none of ['.implode(', ', self::SERVICE_TYPES).']. Add the right value to SERVICE_TYPES in '.static::class.'.');

            return;
        }

        $disk = Storage::disk((string) config('marketplace.disk', 'public'));
        $path = 'marketplace/categories/'.self::CATEGORY_SLUG.'.svg';

        if (! $disk->exists($path)) {
            $disk->put($path, ArtworkGenerator::svg(self::CATEGORY_SLUG, ['#0ea5e9', '#1e3a8a', '#7dd3fc'], 640, 480));
        }

        $description = 'Growth and promotion services for your social profiles, fulfilled through approved providers.';

        DB::table('categories')->insert($this->only('categories', [
            'parent_id' => null, 'slug' => self::CATEGORY_SLUG, 'name' => 'Social media growth', 'description' => $description,
            'service_type' => $type, 'is_active' => true, 'is_featured' => false, 'requires_seller_kyc' => false,
            'requires_provider' => true,       // keeps it out of the peer marketplace browse: it has its own page
            'is_admin_fulfilled' => false, 'sort_order' => 900, 'meta_title' => 'Social media growth', 'meta_description' => $description,
            'media_type' => 'image', 'image' => $path, 'image_alt' => 'Social media growth', 'icon' => null, 'glyph' => null,
            'color' => '#0ea5e9', 'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    private function only(string $table, array $row): array
    {
        $this->columns[$table] ??= Schema::getColumnListing($table);

        return array_intersect_key($row, array_flip($this->columns[$table]));
    }
}