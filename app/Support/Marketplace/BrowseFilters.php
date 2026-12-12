<?php

namespace App\Support\Marketplace;

/** Validated browse input. Built only through sanitize(): nothing from the URL reaches a query unchecked. */
final readonly class BrowseFilters
{
    public function __construct(
        public string $search = '',
        public ?string $category = null,
        public string $sort = 'recommended',
        public bool $instantOnly = false,
        public bool $inStockOnly = false,
        public ?string $platform = null,
        public ?string $minPrice = null,
        public ?string $maxPrice = null,
    ) {}

    /** @param array<string, mixed> $input */
    public static function sanitize(array $input, string $defaultSort = 'recommended', int $minSearch = 2): self
    {
        $sorts = array_keys((array) config('marketplace.sorts', []));

        $search = (string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) ($input['search'] ?? ''));
        $search = mb_substr(trim($search), 0, (int) config('marketplace.search.max_length', 60));

        if (mb_strlen($search) < max(1, $minSearch)) {
            $search = '';
        }

        $category = $input['category'] ?? null;
        $category = is_string($category) && preg_match('/^[a-z0-9][a-z0-9-]{0,120}$/', $category) === 1 ? $category : null;

        $sort = (string) ($input['sort'] ?? '');
        $sort = in_array($sort, $sorts, true) ? $sort : (in_array($defaultSort, $sorts, true) ? $defaultSort : 'recommended');

        $platform = $input['platform'] ?? null;
        $platform = is_string($platform) && preg_match('/^[\p{L}\p{N} ._&+-]{1,60}$/u', $platform) === 1 ? $platform : null;

        $min = MoneyMath::tryDecimal($input['minPrice'] ?? null);
        $max = MoneyMath::tryDecimal($input['maxPrice'] ?? null);
        $min = $min?->isGreaterThan('1000000000') ? null : $min;
        $max = $max?->isGreaterThan('1000000000') ? null : $max;

        if ($min !== null && $max !== null && $min->isGreaterThan($max)) {
            [$min, $max] = [$max, $min];
        }

        return new self(
            search: $search,
            category: $category,
            sort: $sort,
            instantOnly: filter_var($input['instantOnly'] ?? false, FILTER_VALIDATE_BOOLEAN),
            inStockOnly: filter_var($input['inStockOnly'] ?? false, FILTER_VALIDATE_BOOLEAN),
            platform: $platform,
            minPrice: $min !== null ? (string) $min : null,
            maxPrice: $max !== null ? (string) $max : null,
        );
    }

    /**
     * LIKE patterns for each search word, escaped with "!" (portable across SQLite, MySQL and PostgreSQL).
     *
     * @return list<string>
     */
    public function likeTerms(): array
    {
        if ($this->search === '') {
            return [];
        }

        $words = preg_split('/\s+/u', $this->search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_map(
            fn (string $word) => '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($word)).'%',
            array_slice($words, 0, (int) config('marketplace.search.max_terms', 5)),
        );
    }

    public function isDefault(): bool
    {
        return $this->search === '' && $this->category === null && ! $this->instantOnly && ! $this->inStockOnly
            && $this->platform === null && $this->minPrice === null && $this->maxPrice === null;
    }
}