<?php

namespace App\Livewire\Websites;

use App\Enums\ServiceType;
use App\Enums\WebsiteServicePackageStatus;
use App\Models\User;
use App\Models\WebsiteServicePackage;
use App\Services\Marketplace\Checkout\CheckoutException;
use App\Services\Websites\WebsitePurchaseService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'Website details'])]
class PackageShow extends Component
{
    public string $slug;

    public string $purchaseKey;

    public function mount(string $slug): void
    {
        $this->slug = $slug;
        $this->purchaseKey = (string) Str::uuid();
    }

    public function purchase(WebsitePurchaseService $purchaseService): void
    {
        $this->resetErrorBag('purchase');

        $buyer = auth()->user();

        abort_unless($buyer instanceof User, 403);

        try {
            $project = $purchaseService->purchase($buyer, $this->slug, $this->purchaseKey, request()->ip());
        } catch (CheckoutException $exception) {
            $this->addError('purchase', $exception->getMessage());

            return;
        }

        $this->redirectRoute('websites.project', ['reference' => $project->reference], navigate: true);
    }

    public function render(): View
    {
        $package = WebsiteServicePackage::query()
            ->where('slug', $this->slug)
            ->where('status', WebsiteServicePackageStatus::Published->value)
            ->whereHas('category', fn ($query) => $query
                ->where('is_active', true)
                ->where('service_type', ServiceType::WebsiteTemplate->value))
            ->with('category:id,name,slug')
            ->firstOrFail();

        $galleryImages = collect([$package->display['url']])
            ->merge(collect($package->gallery ?? [])->map(fn (mixed $path) => $this->galleryUrl($path)))
            ->filter(fn (mixed $url) => is_string($url) && $url !== '')
            ->unique()
            ->values();

        return view('livewire.websites.package-show', [
            'package' => $package,
            'galleryImages' => $galleryImages,
            'demoUrl' => $this->safeExternalUrl($package->demo_url),
            'videoUrl' => $this->safeExternalUrl($package->video_url),
        ]);
    }

    private function galleryUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return preg_match('#^https?://#i', $path) === 1
            ? $path
            : Storage::disk('public')->url($path);
    }

    private function safeExternalUrl(?string $url): ?string
    {
        if ($url === null || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) ? $url : null;
    }
}
