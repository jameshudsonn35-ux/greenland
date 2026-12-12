<?php

namespace App\Models;

use App\Enums\SettingType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property SettingType $type
 * @property string $group
 * @property string $label
 * @property string|null $description
 * @property bool $is_public
 * @property int $sort_order
 * @property array<string, mixed>|null $options
 * @property string|null $rules
 * @property string|null $default_value
 * @property bool $is_sensitive
 * @property bool $is_locked
 * @property int|null $updated_by
 */
class Setting extends Model
{
    private const CACHE_KEY = 'settings.all';

    protected $fillable = [
        'key', 'value', 'type', 'group', 'label', 'description', 'is_public',
        'sort_order', 'options', 'rules', 'default_value', 'is_sensitive', 'is_locked', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => SettingType::class,
            'is_public' => 'boolean',
            'is_sensitive' => 'boolean',
            'is_locked' => 'boolean',
            'options' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flush());
        static::deleted(fn () => static::flush());
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return Collection<int|string, Setting> keyed by setting key */
    protected static function registry(): Collection
    {
        $attributes = Cache::get(self::CACHE_KEY);

        if (! is_array($attributes)) {
            $attributes = self::loadRegistryAttributes();

            Cache::forever(self::CACHE_KEY, $attributes);
        }

        return static::hydrate($attributes)->keyBy('key');
    }

    /** @return list<array<string, mixed>> */
    private static function loadRegistryAttributes(): array
    {
        $attributes = [];

        foreach (static::query()->get() as $setting) {
            $attributes[] = $setting->getAttributes();
        }

        return $attributes;
    }

    /** Typed value of a setting, or $default when it does not exist or has no value. */
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::registry()->get($key);

        return $row?->typedValue() ?? $default;
    }

    public static function has(string $key): bool
    {
        return static::registry()->has($key);
    }

    /** @return array<string, mixed> All settings of one group as key => typed value. */
    public static function group(string $group): array
    {
        return static::registry()->where('group', $group)
            ->mapWithKeys(fn (self $s) => [$s->key => $s->typedValue()])->all();
    }

    /**
     * Only the settings that are safe to expose to the browser: is_public = true,
     * never sensitive, never encrypted.
     *
     * @return array<string, mixed>
     */
    public static function publicValues(): array
    {
        return static::registry()
            ->filter(fn (self $s) => $s->is_public && ! $s->is_sensitive && $s->type !== SettingType::Encrypted)
            ->mapWithKeys(fn (self $s) => [$s->key => $s->typedValue()])->all();
    }

    public function typedValue(): mixed
    {
        return $this->type->cast($this->value ?? $this->default_value);
    }

    /** @return BelongsTo<Admin, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'updated_by');
    }

    /** @return HasMany<SettingAudit, $this> */
    public function audits(): HasMany
    {
        return $this->hasMany(SettingAudit::class);
    }
}
