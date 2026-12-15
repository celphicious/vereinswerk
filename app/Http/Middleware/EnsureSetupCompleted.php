<?php

namespace App\Http\Middleware;

use App\Services\SetupService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Solange die Einrichtung nicht abgeschlossen ist und noch kein Benutzer existiert, leiten alle Web-Routen
 * auf den Einrichtungs-Hinweis (bzw. in der lokalen Entwicklung direkt auf /setup) um.
 * Bestehende Installationen (Benutzer vorhanden oder setup_completed_at gesetzt) sind nicht betroffen.
 */
class EnsureSetupCompleted
{
    /** Pfade, die nie umgeleitet werden. */
    private const OPEN = ['setup', 'setup-required', 'up'];

    public function __construct(private readonly SetupService $setup)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $path = trim($request->path(), '/');

        if ($this->isOpen($path) || $this->setup->isCompleted() || $this->setup->hasUsers()) {
            return $next($request);
        }

        if (app()->environment('local')) {
            return redirect('/setup');
        }

        return redirect('/setup-required');
    }

    private function isOpen(string $path): bool
    {
        if (in_array($path, self::OPEN, true) || str_starts_with($path, 'setup/')) {
            return true;
        }

        // Dateien (Assets, Favicon, Uploads), die nicht über Routen laufen
        return (bool) preg_match('#^(build|storage|images|css|js|fonts|vendor)/#', $path) || $path === 'favicon.ico';
    }
}
