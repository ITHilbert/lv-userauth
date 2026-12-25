<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Router;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use ITHilbert\UserAuth\Http\Middleware\EnforcePasswordPolicy;
use ITHilbert\UserAuth\Http\Middleware\EnsureOidcEnabled;
use ITHilbert\UserAuth\Http\Middleware\EnsurePasskeyEnabled;
use ITHilbert\UserAuth\Http\Middleware\EnsureRechteFormularEnabled;
use ITHilbert\UserAuth\Http\Middleware\EnsureRegistrationEnabled;
use ITHilbert\UserAuth\Http\Middleware\EnsureSocialLoginEnabled;
use ITHilbert\UserAuth\Http\Middleware\hasPermission;
use ITHilbert\UserAuth\Http\Middleware\hasPermissionAnd;
use ITHilbert\UserAuth\Http\Middleware\hasPermissionOr;
use ITHilbert\UserAuth\Http\Middleware\hasRole;
use ITHilbert\UserAuth\Http\Middleware\isAdmin;
use ITHilbert\UserAuth\Http\Middleware\isDev;
use ITHilbert\UserAuth\Http\Middleware\TwoFactorMiddleware;

/**
 * Eintrag der userauth-Middlewares in Router und HTTP-Kernel: Stellung in der Middleware-Priorität und
 * Vorprüfungen in der Gruppe `web`.
 *
 * Die Rechte-Middlewares laufen vor dem Route-Model-Binding (`SubstituteBindings`), sonst verrät die Antwort
 * (404 statt Ablehnung), welche IDs existieren. Die Vorprüfungen, die userauth in die Gruppe `web` einträgt
 * (Passwort-Ablauf, Abmelden alter Sitzungen ohne 2FA-Markierung), laufen weiterhin vor der Rechteprüfung.
 *
 * Die Schalter-Middlewares (z. B. Registrierung oder Social Login aus → 404) laufen direkt nach dem Sitzungsstart und damit vor der
 * CSRF-Prüfung der Gruppe `web` (die nicht in der Priorität steht): Eine abgeschaltete Funktion antwortet auf
 * jede Methode mit 404 statt mit 419.
 */
final class MiddlewarePrioritaet
{
    /** @var list<class-string> Middlewares, die userauth in die Gruppe `web` einträgt */
    public const VORPRUEFUNGEN = [EnforcePasswordPolicy::class, TwoFactorMiddleware::class];

    /** @var list<class-string> Middlewares, die eine abgeschaltete Funktion mit 404 beantworten */
    public const SCHALTER = [EnsureRegistrationEnabled::class, EnsureSocialLoginEnabled::class, EnsureOidcEnabled::class, EnsurePasskeyEnabled::class, EnsureRechteFormularEnabled::class];

    /** @var list<class-string> */
    public const RECHTE = [hasPermission::class, hasPermissionAnd::class, hasPermissionOr::class, hasRole::class, isAdmin::class, isDev::class];

    /**
     * Liste mit den userauth-Einträgen an ihrer Stelle: die Schalter direkt vor `ShareErrorsFromSession` (fehlt es,
     * direkt nach `StartSession`, fehlt auch das, am Anfang), die Vorprüfungen und danach die Rechte direkt vor
     * `SubstituteBindings` (fehlt es, am Ende). Vorhandene userauth-Einträge werden entfernt und neu gesetzt
     * (kein doppelter Eintrag, auch ein falsch platzierter Host-Eintrag landet an der richtigen Stelle);
     * alle anderen Einträge bleiben in ihrer Reihenfolge.
     *
     * @param  array<int, string>  $prioritaet
     * @return list<string>
     */
    public static function einordnen(array $prioritaet): array
    {
        $eigene = [...self::VORPRUEFUNGEN, ...self::RECHTE];
        $fremde = array_values(array_filter(
            $prioritaet,
            static fn (string $eintrag): bool => ! in_array($eintrag, [...self::SCHALTER, ...$eigene], true),
        ));

        $stelle = array_search(SubstituteBindings::class, $fremde, true);
        array_splice($fremde, $stelle === false ? count($fremde) : $stelle, 0, $eigene);

        array_splice($fremde, self::stelleDerSchalter($fremde), 0, self::SCHALTER);

        return $fremde;
    }

    /**
     * @param  list<string>  $prioritaet
     */
    private static function stelleDerSchalter(array $prioritaet): int
    {
        $fehler = array_search(ShareErrorsFromSession::class, $prioritaet, true);
        if ($fehler !== false) {
            return $fehler;
        }

        $sitzung = array_search(StartSession::class, $prioritaet, true);

        return $sitzung === false ? 0 : $sitzung + 1;
    }

    /**
     * Trägt Priorität und Vorprüfungen (Gruppe `web`) in Router und Kernel ein.
     *
     * Die Vorprüfungen müssen auch im Kernel stehen: Ändert ein anderes Paket später den Kernel (z. B. Sanctum mit
     * `prependToMiddlewarePriority`), schreibt dieser seine Gruppen auf den Router zurück; nur dort eingetragene
     * Prüfungen gingen verloren (#5171). Ohne Gruppe `web` im Kernel wird dort nichts eingetragen.
     *
     * Grundlage der Priorität ist die Router-Liste: Jede Änderung über den Kernel landet auch dort, umgekehrt nicht – Pakete,
     * die vor userauth booten, tragen sich bei einem vor dem Boot erzeugten Kernel (`public/index.php`) nur am
     * Router ein. Der Kernel schreibt beim Setzen seine Priorität, Gruppen und Aliase auf den Router zurück;
     * die Gruppen und Aliase des Routers (dort von anderen Paketen ergänzt) werden deshalb wiederhergestellt.
     * Danach kommen die Vorprüfungen an den Router: Entsteht der Kernel erst nach dem Boot, hat sein Konstruktor
     * die Router-Gruppen schon überschrieben, die gesicherten enthalten sie dann nicht.
     */
    public static function inRouterUndKernel(Router $router, HttpKernel $kernel): void
    {
        $gruppen = $router->getMiddlewareGroups();
        $aliase = $router->getMiddleware();

        $kernel->setMiddlewarePriority(self::einordnen($router->middlewarePriority));

        if (array_key_exists('web', $kernel->getMiddlewareGroups())) {
            foreach (self::VORPRUEFUNGEN as $middleware) {
                $kernel->appendMiddlewareToGroup('web', $middleware);
            }
        }

        foreach ($gruppen as $name => $middlewares) {
            $router->middlewareGroup($name, $middlewares);
        }

        foreach ($aliase as $name => $middleware) {
            $router->aliasMiddleware($name, $middleware);
        }

        self::vorpruefungenAmRouter($router);
    }

    /**
     * Trägt die Vorprüfungen am Ende der Router-Gruppe `web` ein; vorhandene Einträge bleiben einfach.
     */
    public static function vorpruefungenAmRouter(Router $router): void
    {
        foreach (self::VORPRUEFUNGEN as $middleware) {
            $router->pushMiddlewareToGroup('web', $middleware);
        }
    }
}
