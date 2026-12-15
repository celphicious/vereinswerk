<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\RedirectIfAuthenticated;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ValidateSignature;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/home');

        // Vertrauenswürdige Proxys (TRUSTED_PROXIES) werden in AppServiceProvider aus der Config gesetzt.
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO |
                Request::HEADER_X_FORWARDED_AWS_ELB
        );

        $middleware->web(append: [
            \App\Http\Middleware\AccessKeyGate::class,
            \App\Http\Middleware\EnsureSetupCompleted::class,
        ]);

        // Einrichtungs-Umleitung muss vor der Authentifizierung greifen (sonst Umweg über /login)
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\EnsureSetupCompleted::class,
        );

        $middleware->alias([
            'auth' => Authenticate::class,
            'guest' => RedirectIfAuthenticated::class,
            'signed' => ValidateSignature::class,
            'setup.access' => \App\Http\Middleware\SetupAccess::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule) {
        if (config('backup.backup.schedule_enabled')) {
            $schedule->command('backup:clean')->daily()->at('01:00');
            $schedule->command('backup:run')->daily()->at('01:30');
        }
        $schedule->command('members:data-quality')->daily()->at('06:15');
        $schedule->command('members:apply-contribution-changes')->daily()->at('06:20');
        $schedule->command('bills:pre-due-reminders')->daily()->at('08:00');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
