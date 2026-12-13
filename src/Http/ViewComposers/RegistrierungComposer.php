<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Http\ViewComposers;

use Illuminate\Contracts\View\View;
use ITHilbert\UserAuth\Application\Registrierung\RegistrierungsZugang;
use ITHilbert\UserAuth\Domain\Registrierung\RegistrierungsModus;

/**
 * Login-Seite und Registrierungsformular: Link „Registrieren“ nur bei offener Registrierung, im Modus `erster`
 * mit Hinweis, dass das Konto Administrator wird – zur Laufzeit (die Routen sind immer registriert, siehe
 * EnsureRegistrationEnabled).
 */
final class RegistrierungComposer
{
    public function __construct(private readonly RegistrierungsZugang $zugang) {}

    public function compose(View $view): void
    {
        $modus = $this->zugang->modus();

        $view->with('registrierungAktiv', $modus !== RegistrierungsModus::Aus);
        $view->with('registrierungErster', $modus === RegistrierungsModus::Erster);
    }
}
