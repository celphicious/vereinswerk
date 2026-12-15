<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        AliasLoader::getInstance()->alias('MailLog', \App\MailLog::class);

        // Mitgliedsarten (Code => MemberType) einmal pro Request/Job laden; wird bei Änderungen verworfen.
        $this->app->scoped('member_types.map', fn () => \App\MemberType::query()->get()->keyBy('code'));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // TRUSTED_PROXIES: "*" (alle, z. B. hinter Caddy/nginx im Container) oder kommagetrennte IPs/CIDR-Bereiche.
        // Über die Config gelesen, damit es auch mit `config:cache` funktioniert.
        $trusted = trim((string) config('app.trusted_proxies', ''));
        if ($trusted !== '') {
            \Illuminate\Http\Middleware\TrustProxies::at($trusted === '*' ? '*' : array_map('trim', explode(',', $trusted)));
        }

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
