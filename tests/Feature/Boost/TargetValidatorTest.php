<?php

use App\Support\Boost\TargetValidator;

it('accepts https links on the platform and keeps the path and query', function () {
    $v = new TargetValidator;

    expect($v->link('https://www.instagram.com/someone/', 'instagram'))->toBe('https://www.instagram.com/someone/')
        ->and($v->link('https://INSTAGRAM.com/p/ABC?x=1', 'instagram'))->toBe('https://instagram.com/p/ABC?x=1')
        ->and($v->link('https://youtu.be/abc123', 'youtube'))->toBe('https://youtu.be/abc123');
});

it('rejects unsafe or wrong links', function (string $input) {
    expect(fn () => (new TargetValidator)->link($input, 'instagram'))->toThrow(InvalidArgumentException::class);
})->with([
    'http scheme' => 'http://instagram.com/a',
    'look-alike host' => 'https://evilinstagram.com/a',
    'host as a prefix' => 'https://instagram.com.evil.com/a',
    'ip address' => 'https://127.0.0.1/a',
    'credentials' => 'https://user:pw@instagram.com/a',
    'port' => 'https://instagram.com:444/a',
    'home page' => 'https://instagram.com/',
    'no path' => 'https://instagram.com',
    'javascript' => 'javascript:alert(1)',
    'whitespace' => 'https://instagram.com/a b',
    'other platform' => 'https://www.tiktok.com/@someone',
    'empty' => '',
]);