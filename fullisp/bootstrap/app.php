<?php

use App\Http\Middleware\AuditAdminActivity;
use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\EnsureModuleAccess;
use App\Http\Middleware\EnsurePlanSelected;
use App\Http\Middleware\EnsureResellerAction;
use App\Http\Middleware\EnsureResellerModule;
use App\Http\Middleware\VerifyAiToken;
use App\Http\Middleware\VerifyHotspotToken;
use App\Http\Middleware\VerifyLogApiToken;
use App\Http\Middleware\VerifyPortalClient;
use App\Http\Middleware\VerifyRadiusToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Reverse proxy and trusted host guards live in AppServiceProvider:
        // this callback runs before the config repository is bound, and env()
        // returns null once the config is cached, so neither can be read here.
        //
        // The framework's own TrustProxies must go: nothing configures it, and it
        // unconditionally calls Request::setTrustedProxies([]) on every request,
        // which wipes the proxies the provider just registered and makes
        // Laravel treat every Cloudflare request as plain HTTP.
        $middleware->remove(TrustProxies::class);

        $middleware->redirectGuestsTo(function () {
            if (request()->is('selfcare/*') || request()->is('selfcare')) {
                return route('selfcare.login');
            }

            if (request()->is('reseller/*') || request()->is('reseller')) {
                return route('reseller.login');
            }

            return route('admin.login');
        });

        $middleware->alias([
            'subscription' => CheckSubscription::class,
            'module' => EnsureModuleAccess::class,
            'plan' => EnsurePlanSelected::class,
            'reseller.module' => EnsureResellerModule::class,
            'reseller.action' => EnsureResellerAction::class,
            'ai.token' => VerifyAiToken::class,
            'radius.token' => VerifyRadiusToken::class,
            'hotspot.token' => VerifyHotspotToken::class,
            'portal.client' => VerifyPortalClient::class,
            'admin.audit' => AuditAdminActivity::class,
            'log.token' => VerifyLogApiToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A stale/expired CSRF token (419) should never strand a user on the
        // framework's "Page Expired" screen: send them back to the matching
        // login form so they get a fresh token and can sign in again. Note the
        // framework maps TokenMismatchException to an HttpException(419) before
        // render callbacks run, so we match on the status code here.
        $exceptions->render(function (HttpException $e, $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->is('selfcare') || $request->is('selfcare/*')) {
                return redirect()->route('selfcare.login');
            }

            if ($request->is('reseller') || $request->is('reseller/*')) {
                return redirect()->route('reseller.login');
            }

            return redirect()->route('admin.login');
        });
    })->create();
