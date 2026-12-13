<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Domain\Registrierung;

/**
 * Stufe der Selbstregistrierung (`userauth.registration.enabled`, #3320).
 */
enum RegistrierungsModus: string
{
    /** Registrierung zu: alle Registrierungsrouten 404, kein Link (Standard). */
    case Aus = 'aus';

    /** Nur das erste Konto, und nur solange die Tabelle users leer ist; dieses Konto wird Administrator. */
    case Erster = 'erster';

    /** Jeder darf sich registrieren (Rolle aus `userauth.registration.role`, Bestätigungsmail). */
    case Alle = 'alle';

    /** Bisherige Einschaltwerte (bool/env) gelten weiter als `alle`. */
    private const array ALLE_WERTE = ['1', 'true', 'on', 'yes', 'alle'];

    /**
     * `alle`: true, 1, "1", "true", "on", "yes", "alle"; `erster`: "erster" (Text ohne Beachtung von
     * Groß-/Kleinschreibung und Randleerzeichen); alles andere (auch Listen, andere Zahlen) wirkt wie `aus`.
     */
    public static function ausWert(mixed $wert): self
    {
        if ($wert === true || $wert === 1) {
            return self::Alle;
        }

        if (! is_string($wert)) {
            return self::Aus;
        }

        $text = strtolower(trim($wert));

        if (in_array($text, self::ALLE_WERTE, true)) {
            return self::Alle;
        }

        return $text === self::Erster->value ? self::Erster : self::Aus;
    }
}
