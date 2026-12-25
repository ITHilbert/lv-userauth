<?php

declare(strict_types=1);

return array_replace_recursive(require __DIR__.'/../../lang/de/password.php', [
    'header_change_text' => 'Hier kannst du dein Passwort ändern.',
    'link_angefordert' => 'Falls zu dieser E-Mail-Adresse ein Konto besteht, haben wir dir einen Link zum Zurücksetzen des Passworts gesendet. Bitte prüfe deinen Posteingang (ggf. auch den Spam-Ordner).',
    'link_angefordert_kennung' => 'Falls zu deiner Eingabe ein Konto besteht, haben wir einen Link zum Zurücksetzen des Passworts an die hinterlegte E-Mail-Adresse gesendet. Bitte prüfe deinen Posteingang (ggf. auch den Spam-Ordner).',
    'forgotten_text_email' => 'Gib deine E-Mail-Adresse ein — wir senden dir einen Reset-Link.',
    'forgotten_text_benutzername' => 'Gib deinen Benutzernamen ein — wir senden dir einen Reset-Link an die hinterlegte E-Mail-Adresse.',
    'forgotten_text_beides' => 'Gib deinen Benutzernamen oder deine E-Mail-Adresse ein — wir senden dir einen Reset-Link an die hinterlegte E-Mail-Adresse. Bei gemeinsam genutzter E-Mail-Adresse bitte den Benutzernamen verwenden.',
    'header_link_angefordert' => 'Bitte prüfe deinen Posteingang',
    'reset_text' => 'Gib dein neues Passwort ein.',
    'link_ungueltig' => 'Der Link zum Zurücksetzen ist ungültig oder abgelaufen. Bitte fordere einen neuen Link an.',
    'abgelaufen' => 'Dein Passwort ist abgelaufen. Bitte vergib aus Sicherheitsgründen ein neues.',
    'haeufig' => 'Dieses Passwort ist zu verbreitet. Bitte wähle ein anderes.',
    'mail' => [
        'einleitung' => 'Du erhältst diese E-Mail, weil für dein Konto das Zurücksetzen des Passworts angefordert wurde. Der Link ist :minutes Minuten gültig.',
        'ignorieren' => 'Wenn du das nicht angefordert hast, ignoriere diese E-Mail. Dein Passwort bleibt unverändert.',
    ],
]);
