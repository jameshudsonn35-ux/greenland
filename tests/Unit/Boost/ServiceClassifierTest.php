<?php

use App\Support\Boost\ServiceClassifier;

it('guesses the platform from the category or name', function (string $category, string $name, ?string $expected) {
    expect(ServiceClassifier::platform($category, $name, ['instagram', 'tiktok', 'youtube', 'x', 'telegram']))->toBe($expected);
})->with([
    ['Instagram Followers', '', 'instagram'],
    ['', 'TikTok Likes [Fast]', 'tiktok'],
    ['YouTube', 'Views', 'youtube'],
    ['Twitter', 'Followers', 'x'],
    ['Telegram', 'Members', 'telegram'],
    ['Mystery', 'Thing', null],
]);

it('only suggests platforms that exist in your database', function () {
    expect(ServiceClassifier::platform('Instagram Followers', '', ['tiktok']))->toBeNull();
});

it('guesses the service type', function (string $name, string $expected) {
    expect(ServiceClassifier::type($name, ''))->toBe($expected);
})->with([
    ['Instagram Story Views', 'story_views'],
    ['YouTube Watch Time', 'watch_time'],
    ['Live Stream Views', 'live_stream_viewers'],
    ['Channel Subscribers', 'subscribers'],
    ['Followers Real', 'followers'],
    ['Custom Comments', 'comments'],
    ['Post Likes', 'likes'],
    ['Video Views', 'views'],
    ['Something else', 'other'],
]);