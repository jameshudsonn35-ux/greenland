<?php

use App\Models\User;
use Illuminate\Support\Facades\Blade;

it('sends guests to log in', function () {
    $this->get(route('boost.new'))->assertRedirect();
    $this->get(route('boost.orders'))->assertRedirect();
});

it('uses a platform image when present and a short name when missing', function () {
    $publicPath = sys_get_temp_dir().'/boost-social-'.uniqid();
    mkdir($publicPath.'/storage/social', 0777, true);
    file_put_contents($publicPath.'/storage/social/instagram.png', 'image');
    app()->usePublicPath($publicPath);

    $instagram = (object) [
        'code' => 'instagram',
        'name' => 'Instagram',
        'media_type' => 'icon',
        'image' => null,
        'image_alt' => null,
        'icon' => 'camera',
        'color' => '#e1306c',
    ];
    $pinterest = (object) [
        'code' => 'pinterest',
        'name' => 'Pinterest',
        'media_type' => 'icon',
        'image' => null,
        'image_alt' => null,
        'icon' => 'bookmark',
        'color' => '#e60023',
    ];

    $instagramHtml = Blade::render('<x-boost.mark :model="$platform" />', ['platform' => $instagram]);
    $pinterestHtml = Blade::render('<x-boost.mark :model="$platform" />', ['platform' => $pinterest]);

    expect($instagramHtml)->toContain('storage/social/instagram.png')
        ->and($pinterestHtml)->toContain('PIN')
        ->not->toContain('<svg');
});

it('shows the order page and the list to a signed-in buyer', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('boost.new'))->assertOk()->assertSee('Social media boosting');
    $this->actingAs($user)->get(route('boost.orders'))->assertOk()->assertSee('No orders here');
});

it('returns 404 for an order that is not yours or does not exist', function () {
    $this->actingAs(User::factory()->create())->get(route('boost.orders.show', ['number' => 'GL-NOPE']))->assertNotFound();
});