<?php

declare(strict_types=1);

return array_replace_recursive(require __DIR__.'/../../lang/de/passkey.php', [
    'bitte_warten' => 'Bitte bestätige auf deinem Gerät …',
    'fehler' => [
        'anmeldung' => 'Die Anmeldung mit Passkey ist fehlgeschlagen. Bitte versuche es erneut.',
        'registrierung' => 'Der Passkey konnte nicht eingerichtet werden. Bitte versuche es erneut.',
        'bestaetigung_erforderlich' => 'Bitte bestätige dich mit deinem aktuellen Passwort oder einem vorhandenen Passkey, bevor du einen Passkey hinzufügst. Hast du kein Passwort, setze es über „Passwort vergessen“.',
        'bestaetigung' => 'Die Bestätigung ist fehlgeschlagen. Bitte versuche es erneut.',
    ],
    'bestaetigung' => [
        'hinweis' => 'Bitte bestätige deine Identität, bevor du einen Passkey hinzufügst. Hast du dein Passwort nicht zur Hand, nutze „Passwort vergessen“ auf der Anmeldeseite.',
    ],
    'verwaltung' => [
        'leer' => 'Du hast noch keinen Passkey eingerichtet.',
        'hinweis_zweitgeraet' => 'Richte einen Passkey auf einem zweiten Gerät ein, damit du bei Verlust eines Geräts weiter Zugang hast.',
        'warnung' => 'Die Anmeldung mit Passwort ist abgeschaltet und dein Konto ist weder mit OIDC noch mit Google verknüpft. Ohne Passkey kannst du dich nicht mehr anmelden.',
    ],
]);
