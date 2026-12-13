<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Application\Registrierung;

use Illuminate\Contracts\Config\Repository;
use ITHilbert\UserAuth\Application\Auth\AnmeldeEinstellungen;
use ITHilbert\UserAuth\Application\Passkey\PasskeyEinstellungen;
use ITHilbert\UserAuth\Domain\Auth\AnmeldeModus;
use ITHilbert\UserAuth\Domain\Passkey\PasswortLoginModus;
use ITHilbert\UserAuth\Domain\Registrierung\RegistrierungsModus;

/**
 * Liest `userauth.registration` zur Laufzeit. Hosts setzen die Gruppe oft als Ganzes (die Paket-Config wird
 * flach gemergt) – fehlende Schlüssel bekommen hier ihre Vorgabe.
 */
final class RegistrierungsEinstellungen
{
    private const STANDARD_MINUTEN = 60;

    public function __construct(
        private readonly Repository $config,
        private readonly AnmeldeEinstellungen $anmeldung,
        private readonly PasskeyEinstellungen $passkey,
    ) {}

    /**
     * Wirksame Stufe aus der Config, ohne Blick in die Datenbank (ob `erster` noch offen ist, prüft
     * RegistrierungsZugang). Die Registrierung erfasst keinen Benutzernamen: Sie gilt nur im Anmeldemodus
     * `email` (AK15). `erster` braucht die Passwort-Anmeldung (`passwort_login` nicht `nie`, #3320 AK7).
     */
    public function modus(): RegistrierungsModus
    {
        if ($this->anmeldung->modus() !== AnmeldeModus::Email) {
            return RegistrierungsModus::Aus;
        }

        $modus = RegistrierungsModus::ausWert($this->config->get('userauth.registration.enabled', false));

        if ($modus === RegistrierungsModus::Erster && $this->passkey->passwortLoginModus() === PasswortLoginModus::Nie) {
            return RegistrierungsModus::Aus;
        }

        return $modus;
    }

    /**
     * Rollen-Schlüssel (`roles.role`) für neue Konten; null = keine Rolle.
     */
    public function rollenSchluessel(): ?string
    {
        $schluessel = $this->config->get('userauth.registration.role');

        if (! is_string($schluessel) || trim($schluessel) === '') {
            return null;
        }

        return trim($schluessel);
    }

    /**
     * Gültigkeit des Bestätigungslinks; leer, keine Zahl oder < 1 → 60 Minuten.
     */
    public function gueltigMinuten(): int
    {
        $minuten = $this->config->get('userauth.registration.verify_ttl_minutes');

        if (! is_numeric($minuten) || (int) $minuten < 1) {
            return self::STANDARD_MINUTEN;
        }

        return (int) $minuten;
    }
}
