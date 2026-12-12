<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class Policy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid', 'slug', 'title', 'subtitle', 'summary',
        'version', 'effective_date', 'last_reviewed_at',
        'content', 'content_format',
        'meta_title', 'meta_description',
        'is_published', 'published_at',
        'show_in_footer', 'footer_label', 'sort_order',
        'requires_acceptance', 'acceptance_required_at_signup', 'acceptance_required_at_deposit',
        'locale',
        'created_by', 'updated_by',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'last_reviewed_at' => 'date',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
            'show_in_footer' => 'boolean',
            'sort_order' => 'integer',
            'requires_acceptance' => 'boolean',
            'acceptance_required_at_signup' => 'boolean',
            'acceptance_required_at_deposit' => 'boolean',
            'meta' => 'array',
        ];
    }

    /* ══════════════════════════════════════════════════════════════════════
       RELATIONSHIPS
       ══════════════════════════════════════════════════════════════════════ */

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /* ══════════════════════════════════════════════════════════════════════
       SCOPES
       ══════════════════════════════════════════════════════════════════════ */

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true)
            ->where(fn ($q2) => $q2->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeFooter(Builder $q): Builder
    {
        return $q->published()->where('show_in_footer', true)->orderBy('sort_order');
    }

    public function scopeRequiringAcceptanceAtSignup(Builder $q): Builder
    {
        return $q->published()->where('acceptance_required_at_signup', true);
    }

    public function scopeRequiringAcceptanceAtDeposit(Builder $q): Builder
    {
        return $q->published()->where('acceptance_required_at_deposit', true);
    }

    public function scopeForLocale(Builder $q, string $locale): Builder
    {
        return $q->where('locale', $locale);
    }

    /* ══════════════════════════════════════════════════════════════════════
       BOOT
       ══════════════════════════════════════════════════════════════════════ */

    protected static function booted(): void
    {
        static::creating(function (self $policy) {
            if (empty($policy->uuid)) {
                $policy->uuid = (string) Str::uuid();
            }

            if (empty($policy->slug)) {
                $policy->slug = Str::slug($policy->title);
            }

            if ($policy->is_published && empty($policy->published_at)) {
                $policy->published_at = now();
            }
        });

        static::updating(function (self $policy) {
            if ($policy->isDirty('is_published') && $policy->is_published && empty($policy->published_at)) {
                $policy->published_at = now();
            }
        });
    }

    /* ══════════════════════════════════════════════════════════════════════
       HELPERS
       ══════════════════════════════════════════════════════════════════════ */

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function renderedContent(): string
    {
        return match ($this->content_format) {
            'markdown' => Str::markdown($this->content, [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ]),
            'html' => (new HtmlSanitizer(
                (new HtmlSanitizerConfig)
                    ->allowSafeElements()
                    ->allowRelativeLinks(),
            ))->sanitize($this->content),
            default => e($this->content),
        };
    }

    /*  public function getSeoTitleAttribute(): string
     {
         return $this->meta_title ?: $this->title . ' — ' . setting('site_name', 'Greenland');
     } */

    public function getSeoDescriptionAttribute(): ?string
    {
        return $this->meta_description ?: $this->summary;
    }

    public function getFooterLabelAttribute(): string
    {
        return $this->attributes['footer_label'] ?? $this->title;
    }

    /**
     * Has this user accepted this version of the policy?
     */
    public function isAcceptedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->acceptances()
            ->where('user_id', $user->id)
            ->where('policy_version', $this->version)
            ->exists();
    }
}
