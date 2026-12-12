<?php

namespace App\Livewire\Business;

use App\Enums\SellerFeatureKey;
use App\Enums\StoryStatus;
use App\Models\SellerProfile;
use App\Models\Story;
use App\Models\StoryView;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts.app', ['title' => 'Stories and promotions'])]
final class Stories extends Component
{
    use WithFileUploads;

    private const BACKGROUNDS = [
        'forest' => 'linear-gradient(135deg,#16a34a,#065f09)',
        'ocean' => 'linear-gradient(135deg,#0284c7,#1e3a8a)',
        'sunset' => 'linear-gradient(135deg,#f97316,#be123c)',
        'violet' => 'linear-gradient(135deg,#8b5cf6,#4c1d95)',
    ];

    public string $caption = '';

    public string $background = 'forest';

    public ?TemporaryUploadedFile $image = null;

    public bool $showCreateForm = false;

    public function openCreate(): void
    {
        $this->currentSeller();
        $this->resetValidation();
        $this->reset(['caption', 'image']);
        $this->background = 'forest';
        $this->showCreateForm = true;
    }

    public function closeCreate(): void
    {
        $this->showCreateForm = false;
        $this->resetValidation();
    }

    public function publishStory(): void
    {
        $user = $this->currentSeller();
        /** @var SellerProfile $profile */
        $profile = $user->sellerProfile()->firstOrFail();

        if ($profile->getAttribute('status') !== 'active') {
            $this->addError('story', __('Publish your storefront before sharing stories with customers.'));

            return;
        }

        $this->caption = trim($this->caption);

        $validated = $this->validate([
            'caption' => ['required_without:image', 'nullable', 'string', 'max:500'],
            'background' => ['required', 'string', Rule::in(array_keys(self::BACKGROUNDS))],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'caption.required_without' => __('Add a caption or choose an image for your story.'),
            'image.image' => __('Choose a valid image file.'),
            'image.mimes' => __('Use a JPG, PNG, or WebP image.'),
            'image.max' => __('The story image must be 5 MB or smaller.'),
        ]);

        $story = DB::transaction(function () use ($user, $validated): ?Story {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->hasStoryCapacity($lockedUser)) {
                return null;
            }

            $imagePath = $this->image?->store('stories/'.$lockedUser->getKey(), 'public');

            return $lockedUser->stories()->create([
                'caption' => $validated['caption'] ?: null,
                'background' => self::BACKGROUNDS[$validated['background']],
                'image_path' => $imagePath,
            ]);
        }, attempts: 3);

        if ($story === null) {
            $this->addError('story', __('Your monthly story allowance has been reached or is not included in your seller plan.'));

            return;
        }

        $this->showCreateForm = false;
        $this->reset(['caption', 'image']);
        $this->background = 'forest';
        $this->dispatch('toast', type: 'success', message: __('Your story is live for 24 hours.'));
    }

    public function removeStory(int $storyId): void
    {
        $user = $this->currentSeller();
        $story = Story::query()
            ->where('user_id', $user->getKey())
            ->whereKey($storyId)
            ->firstOrFail();
        $imagePath = $story->getAttribute('image_path');

        $story->forceFill(['status' => StoryStatus::Removed])->save();

        if (\is_string($imagePath) && $imagePath !== '') {
            $disk = Storage::disk('public');

            if ($disk->exists($imagePath) && ! $disk->delete($imagePath)) {
                $this->addError('story', __('The story was removed, but its image could not be deleted.'));

                return;
            }
        }

        $this->dispatch('toast', type: 'success', message: __('Story removed from your storefront.'));
    }

    public function render(): View
    {
        $user = $this->currentSeller();
        /** @var SellerProfile $profile */
        $profile = $user->sellerProfile()->firstOrFail();
        $entitlement = $user->sellerFeature(SellerFeatureKey::StoriesPerMonth);
        $storiesThisMonth = $this->storiesThisMonth($user);
        $storyLimit = $entitlement?->is_unlimited ? null : (int) ($entitlement?->limit_value ?? 0);
        $canCreate = $profile->getAttribute('status') === 'active'
            && $entitlement !== null
            && ($entitlement->is_unlimited || $storyLimit > 0 && $storiesThisMonth < $storyLimit);
        $stories = Story::query()
            ->where('user_id', $user->getKey())
            ->latest('published_at')
            ->limit(12)
            ->get(['id', 'caption', 'image_path', 'background', 'status', 'views_count', 'published_at', 'expires_at']);

        return view('livewire.business.stories', [
            'stories' => $stories,
            'profile' => $profile,
            'liveStoryCount' => Story::query()
                ->live()
                ->where('user_id', $user->getKey())
                ->count(),
            'storiesThisMonth' => $storiesThisMonth,
            'storyLimit' => $storyLimit,
            'remainingStories' => $storyLimit === null ? null : max(0, $storyLimit - $storiesThisMonth),
            'canCreate' => $canCreate,
            'totalViews' => StoryView::query()
                ->whereHas('story', static fn (Builder $stories): Builder => $stories->where('user_id', $user->getKey()))
                ->where('viewed_at', '>=', now()->startOfMonth())
                ->count(),
            'backgrounds' => [
                'forest' => __('Forest green'),
                'ocean' => __('Ocean blue'),
                'sunset' => __('Sunset'),
                'violet' => __('Violet'),
            ],
            'selectedBackground' => self::BACKGROUNDS[$this->background] ?? self::BACKGROUNDS['forest'],
            'storeUrl' => route('store.show', ['slug' => $profile->getAttribute('slug')]),
        ]);
    }

    private function hasStoryCapacity(User $user): bool
    {
        $entitlement = $user->sellerFeature(SellerFeatureKey::StoriesPerMonth);

        if ($entitlement === null) {
            return false;
        }

        if ($entitlement->is_unlimited) {
            return true;
        }

        $limit = (int) ($entitlement->limit_value ?? 0);

        return $limit > 0 && $this->storiesThisMonth($user) < $limit;
    }

    private function storiesThisMonth(User $user): int
    {
        return Story::query()
            ->withTrashed()
            ->where('user_id', $user->getKey())
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();
    }

    private function currentSeller(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);
        abort_unless($user->activeSellerSubscription() !== null && $user->sellerProfile()->exists(), 403);

        return $user;
    }
}
