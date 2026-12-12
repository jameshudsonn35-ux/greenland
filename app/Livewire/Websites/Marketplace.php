<?php

namespace App\Livewire\Websites;

use App\Enums\ServiceType;
use App\Enums\WebsiteServicePackageStatus;
use App\Models\Category;
use App\Models\WebsiteServicePackage;
use App\Support\Marketplace\MoneyFormatter;
use App\Support\Money\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'Ready-made websites'])]
class Marketplace extends Component
{
    use WithPagination;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'category', history: true)]
    public string $category = '';

    #[Url(as: 'tech', history: true)]
    public string $tech = '';

    #[Url(as: 'currency', history: true)]
    public string $currency = '';

    #[Url(as: 'min', history: true)]
    public string $min = '';

    #[Url(as: 'max', history: true)]
    public string $max = '';

    #[Url(as: 'sort', history: true)]
    public string $sort = 'featured';

    public function updated(string $name): void
    {
        if (! str_starts_with($name, 'paginators')) {
            $this->resetPage();
        }
    }

    public function updatedCurrency(): void
    {
        $this->normalizeCurrency();
        $this->reset(['min', 'max']);
        $this->resetValidation(['min', 'max']);
        $this->resetPage();
    }

    public function selectCategory(string $slug = ''): void
    {
        $this->category = $slug !== '' && preg_match('/^[a-z0-9][a-z0-9-]{0,189}$/', $slug) === 1
            ? $slug
            : '';
        $this->resetPage();
    }

    public function selectTechnology(string $technology = ''): void
    {
        $this->tech = $technology;
        $this->resetPage();
    }

    public function clearFilter(string $key): void
    {
        match ($key) {
            'category' => $this->category = '',
            'tech' => $this->tech = '',
            'price' => [$this->min, $this->max] = ['', ''],
            default => null,
        };

        $this->resetPage();
    }

    public function clear(): void
    {
        $this->reset(['search', 'category', 'tech', 'min', 'max', 'sort']);
        $this->sort = 'featured';
        $this->resetValidation();
        $this->resetPage();
    }

    public function render(): View
    {
        $currencies = $this->publishedPackages()
            ->select('currency_code')
            ->distinct()
            ->orderBy('currency_code')
            ->pluck('currency_code')
            ->all();
        $this->normalizeCurrency($currencies);

        $categories = Category::query()
            ->active()
            ->where('service_type', ServiceType::WebsiteTemplate->value)
            ->withCount([
                'websiteServicePackages as packages_count' => fn (Builder $query) => $query
                    ->where('status', WebsiteServicePackageStatus::Published->value),
            ])
            ->get(['id', 'name', 'slug']);

        $technologyQuery = $this->publishedPackages()->when(
            $this->currency !== '',
            fn (Builder $query) => $query->where('currency_code', $this->currency),
        );

        if ($this->category !== '') {
            $technologyQuery->whereHas('category', fn (Builder $query) => $query->where('slug', $this->category));
        }

        $technologies = $technologyQuery
            ->get(['technology_stack'])
            ->flatMap(fn (WebsiteServicePackage $package) => $package->technology_stack ?? [])
            ->filter(fn (mixed $technology) => is_string($technology) && trim($technology) !== '')
            ->map(fn (string $technology) => trim($technology))
            ->unique(fn (string $technology) => mb_strtolower($technology))
            ->sortBy(fn (string $technology) => mb_strtolower($technology))
            ->values();

        if (! $technologies->containsStrict($this->tech)) {
            $this->tech = '';
        }

        $query = $this->publishedPackages()->with('category:id,name,slug');

        if ($this->category !== '') {
            $query->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery->where('slug', $this->category));
        }

        if ($this->currency !== '') {
            $query->where('currency_code', $this->currency);
        }

        $search = Str::limit(trim($this->search), 100, '');

        if ($search !== '') {
            $query->where(fn (Builder $searchQuery) => $searchQuery
                ->where('name', 'like', '%'.$search.'%')
                ->orWhere('short_description', 'like', '%'.$search.'%')
                ->orWhere('description', 'like', '%'.$search.'%'));
        }

        if ($this->tech !== '') {
            $query->whereJsonContains('technology_stack', $this->tech);
        }

        $currencyInfo = $this->currency !== '' ? MoneyFormatter::currency($this->currency) : null;
        $minimum = $currencyInfo !== null ? $this->priceBound($this->min, 'min', $currencyInfo->decimals) : null;
        $maximum = $currencyInfo !== null ? $this->priceBound($this->max, 'max', $currencyInfo->decimals) : null;

        if ($minimum !== null) {
            $query->where('price_minor', '>=', $minimum);
        }

        if ($maximum !== null) {
            $query->where('price_minor', '<=', $maximum);
        }

        if (! in_array($this->sort, ['featured', 'new', 'popular', 'low', 'high'], true)) {
            $this->sort = 'featured';
        }

        match ($this->sort) {
            'new' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'popular' => $query->orderByDesc('purchases_count')->orderByDesc('published_at')->orderByDesc('id'),
            'low' => $query->orderBy('price_minor')->orderBy('id'),
            'high' => $query->orderByDesc('price_minor')->orderByDesc('id'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id'),
        };

        $packages = $query->paginate(12);
        $activeCategory = $categories->firstWhere('slug', $this->category);

        return view('livewire.websites.marketplace', [
            'packages' => $packages,
            'categories' => $categories,
            'technologies' => $technologies,
            'currencies' => $currencies,
            'activeCategory' => $activeCategory,
            'filterCount' => (int) ($this->category !== '') + (int) ($this->tech !== '') + (int) ($this->min !== '' || $this->max !== ''),
        ]);
    }

    private function publishedPackages(): Builder
    {
        return WebsiteServicePackage::query()
            ->where('status', WebsiteServicePackageStatus::Published->value)
            ->whereHas('category', fn (Builder $query) => $query
                ->where('is_active', true)
                ->where('service_type', ServiceType::WebsiteTemplate->value));
    }

    /**
     * @param  list<string>|null  $currencies
     */
    private function normalizeCurrency(?array $currencies = null): void
    {
        $currencies ??= $this->publishedPackages()
            ->select('currency_code')
            ->distinct()
            ->orderBy('currency_code')
            ->pluck('currency_code')
            ->all();

        if ($currencies === []) {
            $this->currency = '';

            return;
        }

        if (! in_array($this->currency, $currencies, true)) {
            $this->currency = in_array('USD', $currencies, true) ? 'USD' : $currencies[0];
        }
    }

    private function priceBound(string $value, string $attribute, int $decimals): ?int
    {
        $this->resetErrorBag($attribute);

        if (trim($value) === '') {
            return null;
        }

        $integerDigits = min(16, 18 - $decimals);
        $pattern = $decimals === 0
            ? '/^\d{1,'.$integerDigits.'}$/'
            : '/^\d{1,'.$integerDigits.'}(?:\.\d{1,'.$decimals.'})?$/';

        if (preg_match($pattern, trim($value)) !== 1) {
            $this->addError($attribute, __('Enter a valid amount using up to :decimals decimal places.', [
                'decimals' => $decimals,
            ]));

            return null;
        }

        return Money::fromDecimal(trim($value), $this->currency, $decimals)->minor;
    }
}
