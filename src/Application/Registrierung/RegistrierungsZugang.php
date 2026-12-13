<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Application\Registrierung;

use ITHilbert\UserAuth\Application\Registrierung\Contracts\RegistrierungsKonten;
use ITHilbert\UserAuth\Domain\Registrierung\RegistrierungsModus;

/**
 * Ist die Registrierung gerade offen, und in welcher Stufe? Zur Request-Zeit: `erster` schließt sich selbst,
 * sobald die Tabelle users eine Zeile hat (auch eine gelöschte), ohne Neustart und ohne Config-Änderung (#3320).
 */
final class RegistrierungsZugang
{
    public function __construct(
        private readonly RegistrierungsEinstellungen $einstellungen,
        private readonly RegistrierungsKonten $konten,
    ) {}

    /**
     * Offene Stufe; Aus, wenn die Registrierung zu ist.
     */
    public function modus(): RegistrierungsModus
    {
        $modus = $this->einstellungen->modus();

        if ($modus === RegistrierungsModus::Erster && $this->konten->gibtEsKonten()) {
            return RegistrierungsModus::Aus;
        }

        return $modus;
    }

    public function offen(): bool
    {
        return $this->modus() !== RegistrierungsModus::Aus;
    }
}
