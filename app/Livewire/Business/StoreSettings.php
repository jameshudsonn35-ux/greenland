<?php

namespace App\Livewire\Business;

use App\Models\Country;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Store settings'])]
class StoreSettings extends Component
{
    public string $store_name = '';

    public string $slug = '';

    public string $tagline = '';

    public string $bio = '';

    public string $country_code = '';

    public string $support_hours = '';

    public string $announcement = '';

    public string $policies = '';

    public function mount(): void
    {
        $profile = $this->currentProfile();

        $this->store_name = (string) $profile->store_name;
        $this->slug = (string) $profile->slug;
        $this->tagline = (string) ($profile->tagline ?? '');
        $this->bio = (string) ($profile->bio ?? '');
        $this->country_code = (string) ($profile->country_code ?? '');
        $this->support_hours = (string) ($profile->support_hours ?? '');
        $this->announcement = (string) ($profile->announcement ?? '');
        $this->policies = (string) ($profile->policies ?? '');
    }

    public function save(): void
    {
        $user = $this->currentUser();
        $profile = $this->currentProfile();
        $validated = $this->validate([
            'store_name' => ['required', 'string', 'max:60'],
            'slug' => [
                'required',
                'string',
                'regex:/\A[a-z0-9][a-z0-9-]{0,119}\z/',
                'max:120',
                Rule::unique('seller_profiles', 'slug')->ignore($profile->getKey()),
            ],
            'tagline' => ['nullable', 'string', 'max:90'],
            'bio' => ['nullable', 'string', 'max:600'],
            'country_code' => [
                'nullable',
                'string',
                'size:2',
                Rule::exists('countries', 'iso2')
                    ->where('is_active', true)
                    ->where('allow_selling', true)
                    ->where(fn (QueryBuilder $query): QueryBuilder => $query
                        ->where('risk_level', '!=', 'blocked')),
            ],
            'support_hours' => ['nullable', 'string', 'max:80'],
            'announcement' => ['nullable', 'string', 'max:200'],
            'policies' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            SellerProfile::query()
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->firstOrFail()
                ->update($validated);
        });

        $this->dispatch('toast', type: 'success', message: __('Store profile saved.'));
    }

    public function render(): View
    {
        $profile = $this->currentProfile();

        return view('livewire.business.store-settings', [
            'countries' => Country::query()
                ->where('is_active', true)
                ->where('allow_selling', true)
                ->where('risk_level', '!=', 'blocked')
                ->orderBy('name')
                ->get(['iso2', 'name']),
            'profile' => $profile,
            'storeUrl' => route('store.show', ['slug' => $profile->slug]),
        ]);
    }

    private function currentProfile(): SellerProfile
    {
        return $this->currentUser()->sellerProfile()->firstOrFail();
    }

    private function currentUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
