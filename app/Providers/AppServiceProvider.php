<?php

namespace App\Providers;

use App\AccountCheck\AccountCheckManager;
use App\Fulfillment\FulfillmentManager;
use App\Integrations\Omnisaku\OmnisakuClient;
use App\Payments\PaymentManager;
use App\Support\StoreSettings;
use App\WhatsApp\WhatsAppManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentManager::class);
        $this->app->singleton(FulfillmentManager::class);
        $this->app->singleton(AccountCheckManager::class);
        $this->app->singleton(WhatsAppManager::class);
        $this->app->scoped(StoreSettings::class);
        $this->app->bind(OmnisakuClient::class, fn () => OmnisakuClient::fromConfig());
    }

    public function boot(): void
    {
        // Lazy loading in a loop is an N+1 bug, fail loudly while developing.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        // Limits are read per request, so a config change applies at once.
        $limit = fn (string $name) => Limit::perMinute((int) config("store.rate_limits.{$name}"));

        // Form endpoints answer with a validation style error so the buyer
        // sees a friendly message instead of a bare 429 page.
        $friendly = fn (string $field) => fn () => back()->withErrors([
            $field => __('Too many attempts. Please wait a minute and try again.'),
        ]);

        RateLimiter::for('checkout', fn (Request $request) => $limit('checkout')->by('checkout|'.$request->ip())->response($friendly('checkout')));
        RateLimiter::for('lookup', fn (Request $request) => $limit('lookup')->by('lookup|'.$request->ip())->response($friendly('invoice')));
        RateLimiter::for('account-check', fn (Request $request) => $limit('account_check')->by('account-check|'.$request->ip()));
        RateLimiter::for('promo', fn (Request $request) => $limit('promo')->by('promo|'.$request->ip()));
        RateLimiter::for('invoice', fn (Request $request) => $limit('invoice')->by('invoice|'.$request->ip()));
        RateLimiter::for('search', fn (Request $request) => $limit('search')->by('search|'.$request->ip()));
        RateLimiter::for('webhook', fn (Request $request) => $limit('webhook')->by('webhook|'.$request->ip()));

        // A code goes out at most three times per address every ten minutes.
        RateLimiter::for('login-code', fn (Request $request) => [
            Limit::perMinutes(10, 3)->by('login-code|'.mb_strtolower(trim((string) $request->input('email'))))->response($friendly('email')),
            Limit::perMinute(10)->by('login-code-ip|'.$request->ip())->response($friendly('email')),
        ]);
        RateLimiter::for('login-verify', fn (Request $request) => Limit::perMinute(10)->by('login-verify|'.$request->ip())->response($friendly('code')));

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login|'.mb_strtolower((string) $request->input('email')).'|'.$request->ip())->response($friendly('email')),
            Limit::perMinute(20)->by('login-ip|'.$request->ip())->response($friendly('email')),
        ]);
    }
}
