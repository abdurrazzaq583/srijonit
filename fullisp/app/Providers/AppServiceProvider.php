<?php

namespace App\Providers;

use App\Auth\PppoeUserProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // PPPoE subscribers log into the self-care app with their (Crypt
        // encrypted, not hashed) router password, which the default eloquent
        // provider cannot validate.
        Auth::provider('pppoe', fn ($app, $config) => new PppoeUserProvider($app['hash'], $config['model']));

        // This runs here rather than in bootstrap/app.php because the
        // withMiddleware() callback fires before the config repository is
        // bound. Reading env() there is not an option either: Laravel skips
        // loading .env once the config is cached, so both the proxy and host
        // guards would silently disable themselves in production.
        $this->trustProxiesBehindReverseProxy();
        $this->restrictTrustedHosts();

        if (config('app.force_https', false)) {
            URL::forceScheme('https');
        }

        View::composer('*', function ($view) {
            $view->with('appName', config('app.name', 'Hotspot Manager'));
        });
    }

    /**
     * Trusting every proxy lets any client forge X-Forwarded-For, which defeats
     * IP throttling and the admin login lockout, so only the proxies that
     * actually front the app are trusted.
     */
    private function trustProxiesBehindReverseProxy(): void
    {
        $proxies = (array) config('app.trusted_proxies', []);

        if ($proxies === []) {
            return;
        }

        Request::setTrustedProxies($proxies, Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_AWS_ELB);
    }

    /**
     * Without host validation a forged Host header can poison password-reset
     * links and every absolute URL the application generates.
     */
    private function restrictTrustedHosts(): void
    {
        $hosts = (array) config('app.trusted_hosts', []);

        if ($hosts === []) {
            return;
        }

        Request::setTrustedHosts(array_map(
            fn (string $host): string => '^'.preg_quote($host, '#').'$',
            $hosts
        ));
    }
}
