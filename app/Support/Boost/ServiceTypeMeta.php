<?php

namespace App\Support\Boost;

final class ServiceTypeMeta
{
    /** @return array{label: string, icon: string} */
    public static function for(string $value): array
    {
        return match ($value) {
            'followers' => ['label' => __('Followers'), 'icon' => 'user-plus'],
            'likes' => ['label' => __('Likes'), 'icon' => 'heart'],
            'views' => ['label' => __('Views'), 'icon' => 'eye'],
            'comments' => ['label' => __('Comments'), 'icon' => 'chat-bubble-left-ellipsis'],
            'shares' => ['label' => __('Shares'), 'icon' => 'share'],
            'saves' => ['label' => __('Saves'), 'icon' => 'bookmark'],
            'subscribers' => ['label' => __('Subscribers'), 'icon' => 'bell'],
            'story_views' => ['label' => __('Story views'), 'icon' => 'play-circle'],
            'watch_time' => ['label' => __('Watch time'), 'icon' => 'clock'],
            'live_stream_viewers' => ['label' => __('Live viewers'), 'icon' => 'signal'],
            'advertising' => ['label' => __('Advertising'), 'icon' => 'megaphone'],
            'creator_promotion' => ['label' => __('Creator promotion'), 'icon' => 'sparkles'],
            default => ['label' => __('Other'), 'icon' => 'squares-2x2'],
        };
    }
}