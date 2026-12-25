<?php

declare(strict_types=1);

return array_replace_recursive(require __DIR__.'/../../lang/de/oidc.php', [
    'abgemeldet' => 'Du wurdest abgemeldet.',
    'errors' => [
        'allgemein' => 'Die Anmeldung über den Anmeldedienst ist fehlgeschlagen. Bitte versuche es erneut oder melde dich hier mit deinem Passwort an.',
    ],
]);
