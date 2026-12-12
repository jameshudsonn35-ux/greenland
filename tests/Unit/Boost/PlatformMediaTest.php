<?php

use App\Support\Boost\PlatformMedia;

it('rejects unsafe media values', function (string $value) {
    expect(PlatformMedia::url($value))->toBeNull();
})->with(['javascript:alert(1)', 'data:image/svg+xml;base64,AAAA', 'http://insecure.test/a.png', '//cdn.test/a.png', '../secret.png', 'images\\social\\x.png', '']);

it('accepts https urls and existing public files only', function () {
    $dir = sys_get_temp_dir().'/gl-pub-'.uniqid();
    mkdir($dir.'/images/social', 0777, true);
    file_put_contents($dir.'/images/social/facebook.png', 'x');
    app()->usePublicPath($dir);

    expect(PlatformMedia::url('https://cdn.test/a.png'))->toBe('https://cdn.test/a.png')
        ->and(PlatformMedia::url('images/social/facebook.png'))->toContain('images/social/facebook.png')
        ->and(PlatformMedia::url('images/social/missing.png'))->toBeNull();
});

it('only returns valid hex colours', function () {
    expect(PlatformMedia::hex('#0ea5e9'))->toBe('#0ea5e9')->and(PlatformMedia::hex('red; x'))->toBeNull();
});