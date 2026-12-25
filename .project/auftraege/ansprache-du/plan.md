# Plan ansprache-du (#5356)
Stand: gebaut und dokumentiert, Nachweis läuft
Paketprüfung: gehört ins Paket, Option mit Standard `sie` (Protokoll #5356; 20 nutzende Apps, alle APP_LOCALE=de)
Bestehende Tests: tests/Feature/PasswortAbgelaufenHinweisTest.php, tests/Feature/EnglischeErfolgsmeldungenTest.php, tests/Feature/LoeschDialogTest.php, tests/Feature/Anmeldung/AnmeldungPerPasswortTest.php

## Weg
- `src/Config/config.php`: `'ansprache' => env('USERAUTH_ANSPRACHE', 'sie')`.
- `registerTranslations()`: bei `du` Namespace `userauth` auf `src/Resources/lang-du` statt `lang`. Laravel legt `lang/vendor/userauth/<sprache>/` selbst darüber. Publish bleibt nur `lang`.
- `lang-du/de/<gruppe>.php`: `return array_replace_recursive(require <lang/de/gruppe>, [nur abweichende Texte])`, für jede Gruppe eine Datei. `lang-du/en/<gruppe>.php`: gibt nur die Datei aus `lang/en` zurück.
- Feste Sätze in Views in die Sprachdateien (de Wortlaut unverändert, en neu):
  login/tailwind 9 → `login.untertitel` · password/editwithtoken/tailwind 14 → `password.reset_text` · password/forgotten/tailwind 17 → `password.forgotten_text_email` · Löschfragen index von user, role, permission → `user.delete_frage`, `role.delete_frage`, `permission.delete_frage`
- `lang/global/de/auth.php` `throttle` → „Zu viele Anmeldeversuche. Bitte in :seconds Sekunden erneut versuchen.“

## Aufgaben
- [x] T1 (AK1–AK7) [pro] Einstellung, Du-Fassung, feste Sätze — Tests: tests/Feature/AnspracheTest.php
- [x] T2 README, CHANGELOG (Moderator)
