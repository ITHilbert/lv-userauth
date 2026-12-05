<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Traits\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ITHilbert\UserAuth\Application\Auth\AnmeldeEinstellungen;
use ITHilbert\UserAuth\Application\Auth\Contracts\KontoZurKennung;
use ITHilbert\UserAuth\Domain\Auth\AnmeldeModus;
use ITHilbert\UserAuth\Infrastructure\Auth\StandardGuard;

trait ThrottlesLogins
{
    /** Länge der Spalte `key` der Cache-Tabelle in Zeichen. */
    private const int CACHE_SCHLUESSEL_MAX = 255;

    /** Request-Attribut mit dem Konto zur Kennung: Die Suche läuft je Anfrage nur einmal. */
    private const string KONTO_ATTRIBUT = 'userauth.drossel_konto';

    /**
     * Determine if the user has too many failed login attempts.
     *
     * @return bool
     */
    protected function hasTooManyLoginAttempts(Request $request)
    {
        return $this->limiter()->tooManyAttempts(
            $this->throttleKey($request), $this->maxAttempts()
        );
    }

    /**
     * Increment the login attempts for the user.
     *
     * @return void
     */
    protected function incrementLoginAttempts(Request $request)
    {
        $this->limiter()->hit(
            $this->throttleKey($request), $this->decayMinutes() * 60
        );
    }

    /**
     * Redirect the user after determining they are locked out.
     *
     * @return void
     *
     * @throws ValidationException
     */
    protected function sendLockoutResponse(Request $request)
    {
        $seconds = $this->limiter()->availableIn(
            $this->throttleKey($request)
        );

        throw ValidationException::withMessages([
            $this->username() => [Lang::get('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ])],
        ])->status(Response::HTTP_TOO_MANY_REQUESTS);
    }

    /**
     * Clear the login locks for the given user credentials.
     *
     * @return void
     */
    protected function clearLoginAttempts(Request $request)
    {
        $this->limiter()->clear($this->throttleKey($request));
    }

    /**
     * Fire an event when a lockout occurs.
     *
     * @return void
     */
    protected function fireLockoutEvent(Request $request)
    {
        event(new Lockout($request));
    }

    /**
     * Drosselschlüssel aus Konto und IP; ohne eindeutiges Konto aus Kennung (kleingeschrieben, um Randleerzeichen
     * bereinigt) und IP.
     *
     * Je Konto, weil die Kollation der Datenbank Schreibvarianten der Kennung (U+200B, Akzente, Vollbreite, ß)
     * demselben Konto zuordnet, die als Text aber je einen eigenen Zähler hätten (#2608). Der Kontoschlüssel steht
     * gehasht darin: feste Länge, auch bei langen String-Schlüsseln oder langem Cache-Präfix.
     * Passt der Schlüssel aus der Kennung mit Präfix und `:timer` nicht in die Cache-Tabelle, steht stattdessen
     * ein Hash darin (#2609).
     *
     * @return string
     */
    protected function throttleKey(Request $request)
    {
        $konto = $this->kontoDerDrosselung($request);

        if ($konto !== null) {
            return 'userauth-login:'.hash('sha256', 'konto:'.$konto.'|'.$request->ip());
        }

        $schluessel = Str::lower(trim((string) $request->input($this->username()))).'|'.$request->ip();
        $bereinigt = $this->limiter()->cleanRateLimiterKey($schluessel);

        // So legt der RateLimiter den längeren seiner beiden Einträge ab.
        $eintrag = $this->cachePraefixDerDrosselung().$bereinigt.':timer';

        return mb_strlen($eintrag, 'UTF-8') <= self::CACHE_SCHLUESSEL_MAX
            ? $schluessel
            : 'userauth-login:'.hash('sha256', $bereinigt);
    }

    /**
     * Schlüssel des Kontos, nach dem die Drosselung zählt, sonst null; je Anfrage gemerkt.
     *
     * Zuerst das einzige Konto zur Kennung (dieselbe Suche wie die Anmeldung). Im Modus `email` ohne Unique-Index
     * kann eine E-Mail mehrfach vergeben sein: Dann zählt das Konto, das die Anmeldung wählt (derselbe User-Provider
     * wie der Guard), damit Schreibvarianten der E-Mail die Sperre nicht umgehen (#2768).
     * Schlägt die Suche fehl (z. B. fehlende Spalte `benutzername`, ungültiges UTF-8 gegen MariaDB), zählt die
     * Drosselung je Kennung; den Fehler meldet die Anmeldung selbst wie bisher.
     */
    private function kontoDerDrosselung(Request $request): int|string|null
    {
        if ($request->attributes->has(self::KONTO_ATTRIBUT)) {
            $gemerkt = $request->attributes->get(self::KONTO_ATTRIBUT);

            return is_int($gemerkt) || is_string($gemerkt) ? $gemerkt : null;
        }

        $kennung = $request->input($this->username());

        $modus = app(AnmeldeEinstellungen::class)->modus();

        try {
            $konto = is_string($kennung)
                ? app(KontoZurKennung::class)->finden($modus, $kennung)
                : null;
        } catch (\RuntimeException) {
            $konto = null;
        }

        if ($konto === null && $modus === AnmeldeModus::Email && is_string($kennung)) {
            $konto = $this->kontoDerAnmeldung($modus, $kennung);
        }

        $request->attributes->set(self::KONTO_ATTRIBUT, $konto);

        return $konto;
    }

    /**
     * Konto, das die Anmeldung im Modus `email` wählen würde: dieselbe Provider-Suche wie der Guard (#2768).
     * Fehler der Suche (falsch konfigurierter Guard, QueryException) ergeben null, nie einen Abbruch.
     */
    private function kontoDerAnmeldung(AnmeldeModus $modus, string $kennung): int|string|null
    {
        try {
            $nutzer = app(StandardGuard::class)->sessionGuard()->getProvider()
                ->retrieveByCredentials([$modus->feld() => $kennung]);
        } catch (\RuntimeException) {
            return null;
        }

        $schluessel = $nutzer?->getAuthIdentifier();

        return is_int($schluessel) || is_string($schluessel) ? $schluessel : null;
    }

    /**
     * Präfix des Stores, in dem der RateLimiter zählt. Bei `failover` kann jeder der Stores schreiben,
     * dort zählt das längste Präfix.
     */
    private function cachePraefixDerDrosselung(): string
    {
        $store = (string) (config('cache.limiter') ?? config('cache.default'));

        return config("cache.stores.{$store}.driver") === 'failover'
            ? $this->laengstesPraefix($store)
            : (string) Cache::store($store)->getStore()->getPrefix();
    }

    /**
     * Aus der Konfiguration statt aus den Stores: Ein ausgefallener Store soll die Anmeldung nicht stören.
     */
    private function laengstesPraefix(string $failover): string
    {
        $laengstes = '';

        foreach ((array) config("cache.stores.{$failover}.stores", []) as $store) {
            $praefix = config("cache.stores.{$store}.driver") === 'failover'
                ? $this->laengstesPraefix((string) $store)
                : (string) (config("cache.stores.{$store}.prefix") ?? config('cache.prefix'));

            if (mb_strlen($praefix, 'UTF-8') > mb_strlen($laengstes, 'UTF-8')) {
                $laengstes = $praefix;
            }
        }

        return $laengstes;
    }

    /**
     * Get the rate limiter instance.
     *
     * @return RateLimiter
     */
    protected function limiter()
    {
        return app(RateLimiter::class);
    }

    /**
     * Get the maximum number of attempts to allow.
     *
     * @return int
     */
    public function maxAttempts()
    {
        return property_exists($this, 'maxAttempts') ? $this->maxAttempts : 5;
    }

    /**
     * Get the number of minutes to throttle for.
     *
     * @return int
     */
    public function decayMinutes()
    {
        return property_exists($this, 'decayMinutes') ? $this->decayMinutes : 1;
    }
}
