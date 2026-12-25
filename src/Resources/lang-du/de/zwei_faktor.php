<?php

declare(strict_types=1);

return array_replace_recursive(require __DIR__.'/../../lang/de/zwei_faktor.php', [
    'hinweis' => 'Wir haben dir einen Sicherheitscode per E-Mail geschickt. Er ist :minutes Minuten gültig.',
    'abgelaufen' => 'Der Code ist abgelaufen. Bitte fordere einen neuen Code an.',
    'gesperrt' => 'Zu viele falsche Codes. Bitte melde dich erneut an.',
    'versand_fehlgeschlagen' => 'Der Code konnte nicht versendet werden. Bitte versuche es später erneut.',
    'neu_anmelden' => 'Deine Anmeldung wurde nicht mit dem Sicherheitscode bestätigt. Bitte melde dich erneut an.',
    'mail' => [
        'betreff' => 'Dein Sicherheitscode',
        'code' => 'Dein Code lautet:',
        'nicht_angemeldet' => 'Falls du dich nicht angemeldet hast, ändere bitte sofort dein Passwort.',
    ],
]);
