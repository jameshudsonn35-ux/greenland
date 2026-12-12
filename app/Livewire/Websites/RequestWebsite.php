<?php

namespace App\Livewire\Websites;

use App\Models\Currency;
use App\Models\User;
use App\Services\Websites\WebsiteRequestService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class RequestWebsite extends Component
{
    public string $name = '';

    public string $businessName = '';

    public string $websiteType = 'business';

    public string $description = '';

    public string $expectedPages = '';

    public string $referenceUrls = '';

    public string $preferredColors = '';

    public string $budgetMin = '';

    public string $budgetMax = '';

    public string $currencyCode = 'USD';

    public string $preferredDeliveryDate = '';

    public string $customerNotes = '';

    public string $idempotencyKey;

    public function mount(): void
    {
        $this->idempotencyKey = (string) Str::uuid();

        if (! Currency::query()->where('code', $this->currencyCode)->where('is_active', true)->exists()) {
            $this->currencyCode = (string) Currency::query()
                ->where('is_active', true)
                ->orderBy('code')
                ->value('code');
        }
    }

    public function submit(WebsiteRequestService $requests): mixed
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'businessName' => ['nullable', 'string', 'max:120'],
            'websiteType' => ['required', Rule::in(array_keys(config('websites.request.form.website_type.options', [])))],
            'description' => ['required', 'string', 'min:30', 'max:10000'],
            'expectedPages' => ['nullable', 'integer', 'min:1', 'max:100'],
            'referenceUrls' => ['nullable', 'string', 'max:2000'],
            'preferredColors' => ['nullable', 'string', 'max:120'],
            'budgetMin' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'budgetMax' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currencyCode' => ['required', 'string', Rule::exists('currencies', 'code')->where('is_active', true)],
            'preferredDeliveryDate' => ['nullable', 'date', 'after_or_equal:today'],
            'customerNotes' => ['nullable', 'string', 'max:5000'],
        ]);

        $referenceUrls = array_values(array_filter(array_map(
            'trim',
            preg_split('/\r\n|\r|\n/', (string) ($data['referenceUrls'] ?? '')) ?: [],
        )));
        Validator::make(['urls' => $referenceUrls], [
            'urls.*' => ['url', 'max:500'],
        ])->validate();

        $project = $requests->submit($user, [
            'name' => $data['name'],
            'business_name' => $data['businessName'] ?: null,
            'website_type' => $data['websiteType'],
            'description' => $data['description'],
            'expected_pages' => blank($data['expectedPages'] ?? null) ? null : (int) $data['expectedPages'],
            'reference_urls' => $referenceUrls,
            'preferred_colors' => $data['preferredColors'] ?: null,
            'budget_min' => blank($data['budgetMin'] ?? null) ? null : (string) $data['budgetMin'],
            'budget_max' => blank($data['budgetMax'] ?? null) ? null : (string) $data['budgetMax'],
            'currency_code' => $data['currencyCode'],
            'preferred_delivery_date' => $data['preferredDeliveryDate'] ?: null,
            'customer_notes' => $data['customerNotes'] ?: null,
        ], $this->idempotencyKey);

        return redirect()->route('websites.project', ['reference' => $project->reference]);
    }

    public function render(): View
    {
        $currencies = Currency::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['code', 'name']);

        return view('livewire.websites.request-website', ['currencies' => $currencies])
            ->layout('layouts.app', ['title' => __(config('websites.request.page_title'))]);
    }
}
