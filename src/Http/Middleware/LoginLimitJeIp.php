<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optionale Drosselung von `POST /login` je IP (#2765): höchstens `userauth.login_limit_je_ip` Anfragen pro Minute,
 * unabhängig von der Kennung; darüber 429 mit `Retry-After`.
 *
 * Die Option wird je Anfrage gelesen; nur eine ganze Zahl > 0 schaltet ein (`true`, `null`, leer, 0, ungültig → aus,
 * dann ohne Zählung und ohne `X-RateLimit`-Header). Bewusst kein benannter Limiter (`throttle:<name>`): Die Route
 * hinge sonst an der Registrierung im RateLimiter-Singleton und antwortete nach dessen Neuaufbau (z. B.
 * `forgetInstance`) mit 500 – auch bei ausgeschalteter Option. Der RateLimiter wird deshalb erst zur Anfragezeit
 * aus dem Container geholt.
 */
final class LoginLimitJeIp
{
    private const PRAEFIX = 'userauth-login-ip:';

    private const FENSTER_SEKUNDEN = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $max = $this->limit();

        if ($max === null) {
            return $next($request);
        }

        $limiter = app(RateLimiter::class);
        $key = self::PRAEFIX.hash('sha256', (string) $request->ip());

        if ($limiter->tooManyAttempts($key, $max)) {
            throw new ThrottleRequestsException('Too Many Attempts.', null, ['Retry-After' => $limiter->availableIn($key)]);
        }

        $limiter->hit($key, self::FENSTER_SEKUNDEN);

        return $next($request);
    }

    private function limit(): ?int
    {
        $wert = config('userauth.login_limit_je_ip');

        if (is_bool($wert)) {
            return null;
        }

        $limit = filter_var($wert, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $limit === false ? null : $limit;
    }
}
