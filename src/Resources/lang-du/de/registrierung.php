<?php

declare(strict_types=1);

return array_replace_recursive(require __DIR__.'/../../lang/de/registrierung.php', [
    'untertitel' => 'Lege ein neues Konto an',
    'schon_registriert' => 'Du hast schon ein Konto?',
    'erster_hinweis' => 'Du legst das erste Konto dieser Anwendung an. Es wird Administrator und hat alle Rechte; danach ist die Registrierung geschlossen.',
    'bestaetigung_offen' => 'Bitte bestätige zuerst deine E-Mail-Adresse über den Link aus unserer E-Mail.',
    'bestaetigung_text' => 'Keine E-Mail erhalten oder Link abgelaufen? Gib deine E-Mail-Adresse ein, wir schicken dir einen neuen Link.',
    'mail_gesendet' => 'Wir haben dir eine E-Mail geschickt. Bitte bestätige deine E-Mail-Adresse über den Link darin, danach kannst du dich anmelden.',
    'link_erneut_gesendet' => 'Falls zu dieser E-Mail-Adresse eine Bestätigung offen ist, haben wir dir einen neuen Link geschickt. Bitte prüfe deinen Posteingang (ggf. auch den Spam-Ordner).',
    'link_ungueltig' => 'Link ungültig oder abgelaufen. Fordere unten einen neuen Link an.',
    'bestaetigt' => 'Deine E-Mail-Adresse ist bestätigt. Du kannst dich jetzt anmelden.',
    'mail' => [
        'einleitung' => 'Bitte bestätige deine E-Mail-Adresse, damit du dich anmelden kannst. Der Link ist :minutes Minuten gültig.',
        'ignorieren' => 'Wenn du kein Konto angelegt hast, ignoriere diese E-Mail. Ohne Bestätigung lässt sich das Konto nicht nutzen.',
    ],
]);
