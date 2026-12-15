<?php

namespace App\Http\Middleware;

use App\Services\SetupService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zugriffsschutz für den Setup-Assistenten.
 *
 *  - abgeschlossen (Setting setup_completed_at)            -> Weiterleitung zum Login (dauerhaft gesperrt)
 *  - es existieren fremde Benutzerkonten                    -> 404 (der Assistent legt nur den ersten Admin an)
 *  - ?token=<SETUP_TOKEN> (hash_equals)                     -> in der Session merken, Redirect ohne Token in der URL
 *  - sonst nur lokal (APP_ENV=local + Zugriff von localhost) ohne Benutzer, oder mit freigeschalteter Session
 */
class SetupAccess
{
    public const SESSION_AUTH = 'setup.authorized';

    public const SESSION_ADMIN = 'setup.admin_id';

    public function __construct(private readonly SetupService $setup)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->setup->isCompleted()) {
            return redirect('/login');
        }

        $ownAdmin = $request->session()->get(self::SESSION_ADMIN);
        if ($this->setup->hasUsers($ownAdmin ? (int) $ownAdmin : null)) {
            abort(404);
        }

        if ($request->query->has('token')) {
            $given = $request->query('token');
            if ($this->setup->tokenValid($given)) {
                $request->session()->put(self::SESSION_AUTH, true);
                $request->session()->regenerate();

                // Token nicht in der URL stehen lassen (Verlauf, Referer, Logs)
                return redirect($request->url());
            }

            return $this->denied();
        }

        if ($request->session()->get(self::SESSION_AUTH)) {
            return $next($request);
        }

        if (app()->environment('local') && in_array($request->ip(), ['127.0.0.1', '::1'], true) && ! $this->setup->hasUsers()) {
            $request->session()->put(self::SESSION_AUTH, true);

            return $next($request);
        }

        return $this->denied();
    }

    private function denied(): Response
    {
        return response()->view('setup.denied', [], 403);
    }
}
