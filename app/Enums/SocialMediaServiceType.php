<?php

namespace App\Enums;

enum SocialMediaServiceType: string
{
    case Followers = 'followers';
    case Likes = 'likes';
    case Views = 'views';
    case Comments = 'comments';
    case Shares = 'shares';
    case Saves = 'saves';
    case Subscribers = 'subscribers';
    case StoryViews = 'story_views';
    case WatchTime = 'watch_time';
    case LiveStreamViewers = 'live_stream_viewers';
    case Advertising = 'advertising';
    case CreatorPromotion = 'creator_promotion';
    case Other = 'other';
}
