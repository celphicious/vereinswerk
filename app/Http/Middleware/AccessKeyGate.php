<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optionaler Zugangsschutz ("Access-Gate") für die gesamte Anwendung.
 *
 * Ist APP_ACCESS_KEY (config app.access_key) leer, ist das Gate deaktiviert.
 * Ist ein Schlüssel gesetzt, muss er einmalig als ?key=… aufgerufen werden;
 * danach merkt sich die Session die Freigabe. Öffentliche Routen
 * (Mitgliedsantrag, Captcha, Selbstauskunft) bleiben ohne Schlüssel erreichbar.
 */
class AccessKeyGate
{
    /** Exakte Pfade (ohne führenden Slash), die immer erlaubt sind. */
    private const OPEN_PATHS = [
        'createMember',
        'doCreateMember',
        'reload-captcha',
        'up',
        // Einrichtungsassistent: durch SETUP_TOKEN geschützt und nach Abschluss gesperrt
        'setup',
        'setup-required',
    ];

    /** Pfad-Präfixe (ohne führenden Slash), die immer erlaubt sind. */
    private const OPEN_PREFIXES = [
        'createMember/',
        'captcha/',
        'selbstauskunft/',
        'setup/',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('app.access_key', '');

        if ($secret === '' || $this->isOpenPath($request->path())) {
            return $next($request);
        }

        $given = $request->query('key');
        if (is_string($given) && hash_equals($secret, $given)) {
            $request->session()->put('access_granted', true);

            return $next($request);
        }

        if ($request->session()->get('access_granted')) {
            return $next($request);
        }

        return response('Dieser Bereich ist geschützt. Bitte den richtigen Zugangslink nutzen.', 403);
    }

    private function isOpenPath(string $path): bool
    {
        $path = trim($path, '/');

        if (in_array($path, self::OPEN_PATHS, true)) {
            return true;
        }

        foreach (self::OPEN_PREFIXES as $prefix) {
            if (str_starts_with($path.'/', $prefix) || str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
