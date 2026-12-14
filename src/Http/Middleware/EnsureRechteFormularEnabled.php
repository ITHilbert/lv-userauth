<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use ITHilbert\UserAuth\Application\Zugriff\RechteFormularEinstellungen;
use Symfony\Component\HttpFoundation\Response;

/**
 * Liefert 404 für die Rechte-Seiten (`permission*`), solange `userauth.rechte_formular` aus ist – vor Anmeldung,
 * Rollenprüfung und CSRF (MiddlewarePrioritaet), damit die Seite weder Gästen noch Nutzern verraten wird.
 * Prüfung zur Request-Zeit: Die Routen bleiben registriert, Umschalten wirkt ohne neuen Routen-Cache.
 */
final class EnsureRechteFormularEnabled
{
    public function __construct(private readonly RechteFormularEinstellungen $einstellungen) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->einstellungen->aktiv(), 404);

        return $next($request);
    }
}
