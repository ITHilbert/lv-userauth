<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class EnforcePasswordPolicy
{
    /** Markiert die Umleitung, damit „Passwort ändern“ den Hinweis in der dann gültigen Sprache ausgibt. */
    public const SITZUNG_ABGELAUFEN = 'userauth_passwort_abgelaufen';

    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Wenn nicht eingeloggt oder Feature deaktiviert ist, durchwinken
        if (! Auth::check() || ! config('userauth.password_policy.enabled', false)) {
            return $next($request);
        }

        // Nicht auf Routen greifen, die zum Ändern des Passworts da sind
        // Ansonsten Endlosschleife
        $route = $request->route() ? $request->route()->getName() : '';
        if (in_array($route, ['password.edit', 'password.update', 'logout'])) {
            return $next($request);
        }

        $user = Auth::user();
        $daysLimit = config('userauth.password_policy.require_change_every_days', 90);

        if ($daysLimit > 0) {
            // Wenn der User kein changed_at hat, setzen wir simulativ sein Registrierungsdatum oder yesterday
            $lastChanged = $user->password_changed_at ? Carbon::parse($user->password_changed_at) : ($user->created_at ?? now()->subDays($daysLimit + 1));

            if ($lastChanged->diffInDays(now()) >= $daysLimit) {
                // Passwort ist abgelaufen - User zwingen
                session()->flash('warning', __('userauth::password.abgelaufen'));
                session()->flash(self::SITZUNG_ABGELAUFEN, true);

                return redirect()->route('password.edit');
            }
        }

        return $next($request);
    }
}
