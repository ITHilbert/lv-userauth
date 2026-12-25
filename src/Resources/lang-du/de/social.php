<?php

declare(strict_types=1);

return array_replace_recursive(require __DIR__.'/../../lang/de/social.php', [
    'hinweis_geloeschtes_konto' => 'Gab es zu deiner E-Mail-Adresse ein gelöschtes Konto, wird es bei der Registrierung endgültig entfernt. Wenn du das nicht möchtest, wende dich bitte an den Support.',
    'errors' => [
        'email_not_verified' => 'Die E-Mail-Adresse deines Kontos beim Anbieter ist nicht bestätigt. Eine Anmeldung ist deshalb nicht möglich.',
        'domain_not_allowed' => 'Die E-Mail-Domain deines Kontos ist für die Anmeldung nicht zugelassen.',
        'email_not_unique' => 'Die Anmeldung über diesen Anbieter ist nicht möglich, weil die E-Mail-Adresse nicht eindeutig ist. Bitte melde dich mit deinem Benutzernamen an.',
        'provider_unavailable' => 'Der Anbieter ist derzeit nicht erreichbar oder die Anmeldung wurde abgebrochen. Bitte versuche es erneut.',
    ],
    'status' => [
        'confirmation_sent' => 'Wir haben dir eine E-Mail mit einem Bestätigungslink geschickt. Bitte bestätige die Verknüpfung, danach kannst du dich anmelden.',
        'link_confirmed' => 'Die Verknüpfung wurde bestätigt. Du kannst dich jetzt anmelden.',
        'connected' => ':provider wurde mit deinem Konto verknüpft.',
    ],
    'confirm' => [
        'text' => 'Möchtest du dein Konto mit :provider verknüpfen? Deine E-Mail-Adresse gilt danach als bestätigt.',
    ],
    'mail' => [
        'confirmation_intro' => 'Jemand hat sich mit einem :provider-Konto angemeldet, das zu deiner E-Mail-Adresse gehört. Bestätige die Verknüpfung innerhalb von :minutes Minuten.',
        'confirmation_ignore' => 'Wenn du das nicht warst, ignoriere diese E-Mail. Es wird nichts verknüpft.',
        'linked_intro' => 'Dein Benutzerkonto wurde soeben mit einem :provider-Konto verknüpft.',
        'linked_warning' => 'Wenn du das nicht warst, ändere bitte sofort dein Passwort und trenne die Verknüpfung.',
    ],
]);
