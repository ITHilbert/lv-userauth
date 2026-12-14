<?php

declare(strict_types=1);

namespace ITHilbert\UserAuth\Application\Zugriff;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;

/**
 * Schalter `userauth.rechte_formular` für die Seiten zum Anlegen, Bearbeiten und Löschen von Rechten.
 * Nicht gesetzt oder leer: an nur in `local` und `testing`; true/1/on/yes (Schreibweise egal): an; sonst aus.
 * Liest Config und Umgebung zur Request-Zeit, damit Umschalten ohne neuen Routen-Cache wirkt.
 */
final class RechteFormularEinstellungen
{
    private const AN_WERTE = ['1', 'true', 'on', 'yes'];

    /** @var list<string> */
    private const ENTWICKLUNG = ['local', 'testing'];

    public function __construct(
        private readonly Repository $config,
        private readonly Application $app,
    ) {}

    public function aktiv(): bool
    {
        $wert = $this->config->get('userauth.rechte_formular');

        if (is_bool($wert)) {
            return $wert;
        }

        $text = is_scalar($wert) ? strtolower(trim((string) $wert)) : '';

        if ($text === '') {
            return $this->app->environment(self::ENTWICKLUNG);
        }

        return in_array($text, self::AN_WERTE, true);
    }
}
