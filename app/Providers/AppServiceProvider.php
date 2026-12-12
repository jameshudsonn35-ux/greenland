<?php

namespace App\Providers;

use App\Services\Boost\BoostProviderManager;
use App\Services\Boost\Contracts\BoostFunds;
use App\Services\Boost\WalletBoostFunds;
use App\Services\Marketplace\Checkout\Contracts\OrderPaymentHandler;
use App\Services\Marketplace\Checkout\WalletOrderPaymentHandler;
use App\View\Composers\LoginViewComposer;
use App\View\Composers\RegisterViewComposer;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(OrderPaymentHandler::class, WalletOrderPaymentHandler::class);
        $this->app->singleton(BoostProviderManager::class);
        $this->app->bind(BoostFunds::class, WalletBoostFunds::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        Blueprint::macro('displayMedia', function () {
            /** @var Blueprint $this */
            $this->enum('media_type', ['image', 'icon', 'glyph', 'none'])->default('none');
            $this->string('image')->nullable();        // storage path or external URL
            $this->string('image_alt')->nullable();
            $this->string('icon', 60)->nullable();     // icon name, e.g. a heroicon
            $this->string('glyph', 8)->nullable();     // emoji or short symbol
            $this->string('color', 30)->nullable();    // brand colour hint
        });
        View::composer('*auth.register', RegisterViewComposer::class);
        View::composer('*auth.login', LoginViewComposer::class);
        RateLimiter::for('marketplace', fn (Request $request) => Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
        RateLimiter::for('boost', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
        RateLimiter::for('domain-search', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
        RateLimiter::for('domain-check', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
        RateLimiter::for('domain-checkout', fn (Request $request) => Limit::perMinute(5)->by($request->user()?->getAuthIdentifier() ?: $request->ip()));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
                ? Password::min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()
                : null,
        );
    }
}
