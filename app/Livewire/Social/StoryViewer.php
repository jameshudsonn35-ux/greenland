<?php

namespace App\Livewire\Social;

use App\Models\Story;
use App\Models\StoryView;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;

class StoryViewer extends Component
{
    public ?int $activeStoryId = null;

    public function render(): View
    {
        $viewer = $this->viewer();
        $stories = $this->visibleStories($viewer)
            ->with([
                'user:id,name,avatar',
                'user.sellerProfile:id,user_id,store_name,slug,is_verified',
            ])
            ->withCount([
                'storyViews as viewer_has_seen' => static fn (Builder $query): Builder => $query
                    ->where('user_id', $viewer->getKey()),
            ])
            ->latest('published_at')
            ->latest('id')
            ->limit(48)
            ->get()
            ->groupBy('user_id')
            ->map(static fn (Collection $sellerStories): Collection => $sellerStories
                ->sortBy([['published_at', 'asc'], ['id', 'asc']])
                ->values());

        $activeStory = $this->activeStoryId === null
            ? null
            : $this->visibleStories($viewer)
                ->with([
                    'user:id,name,avatar',
                    'user.sellerProfile:id,user_id,store_name,slug,is_verified',
                ])
                ->find($this->activeStoryId);
        $activeStories = $activeStory === null
            ? collect()
            : $this->visibleStories($viewer)
                ->where('user_id', $activeStory->user_id)
                ->with([
                    'user:id,name,avatar',
                    'user.sellerProfile:id,user_id,store_name,slug,is_verified',
                ])
                ->orderBy('published_at')
                ->orderBy('id')
                ->get();
        $activeStoryIndex = $activeStory === null
            ? false
            : $activeStories->search(static fn (Story $story): bool => $story->is($activeStory));

        return view('livewire.social.story-viewer', [
            'stories' => $stories,
            'activeStory' => $activeStory,
            'activeStories' => $activeStories,
            'activeStoryIndex' => $activeStoryIndex,
            'hasPrevious' => is_int($activeStoryIndex) && $activeStoryIndex > 0,
            'hasNext' => is_int($activeStoryIndex) && $activeStoryIndex < $activeStories->count() - 1,
        ]);
    }

    public function openStory(int $storyId): void
    {
        $viewer = $this->viewer();
        $story = $this->visibleStories($viewer)->findOrFail($storyId);
        $view = StoryView::query()->firstOrCreate(
            [
                'story_id' => $story->getKey(),
                'user_id' => $viewer->getKey(),
            ],
            ['viewed_at' => now()],
        );

        if ($view->wasRecentlyCreated) {
            $story->increment('views_count');
        }

        $this->activeStoryId = (int) $story->getKey();
    }

    public function previousStory(): void
    {
        $this->navigateStory(-1);
    }

    public function nextStory(): void
    {
        $this->navigateStory(1);
    }

    public function closeViewer(): void
    {
        $this->activeStoryId = null;
    }

    private function navigateStory(int $direction): void
    {
        $viewer = $this->viewer();
        $activeStory = $this->activeStoryId === null
            ? null
            : $this->visibleStories($viewer)->find($this->activeStoryId);

        if ($activeStory === null) {
            $this->closeViewer();

            return;
        }

        $storyIds = $this->visibleStories($viewer)
            ->where('user_id', $activeStory->user_id)
            ->orderBy('published_at')
            ->orderBy('id')
            ->pluck('id');
        $activeIndex = $storyIds->search($activeStory->getKey());
        $nextStoryId = $activeIndex === false ? null : $storyIds->get($activeIndex + $direction);

        if ($nextStoryId === null) {
            if ($direction > 0) {
                $this->closeViewer();
            }

            return;
        }

        $this->openStory((int) $nextStoryId);
    }

    private function visibleStories(User $viewer): Builder
    {
        return Story::query()
            ->live()
            ->where('user_id', '!=', $viewer->getKey())
            ->whereHas('user', static fn (Builder $user): Builder => $user
                ->where('is_seller', true)
                ->whereHas('sellerProfile', static fn (Builder $profile): Builder => $profile
                    ->where('status', 'active')));
    }

    private function viewer(): User
    {
        $viewer = auth()->user();

        abort_unless($viewer instanceof User, 401);

        return $viewer;
    }
}
