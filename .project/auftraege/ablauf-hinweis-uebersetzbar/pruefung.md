# Prüfung: ablauf-hinweis-uebersetzbar — 2026-12-25
| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| AK7 „kommt der Hinweis … aus `userauth::password.abgelaufen`“ | bestanden | `EnforcePasswordPolicy.php:42`; `PasswortAbgelaufenHinweisTest` grün |
| AK7 „in der Sprache der Anwendung“ – Sprache steht vor der Anfrage fest (`app.locale`) | bestanden | Test je Sprache de/en grün |
| AK7 „in der Sprache der Anwendung“ – Sprache setzt eine Middleware, die an `web` angehängt ist | nicht bestanden | Eigene Probe mit echten Aufrufen, Sitzungssprache `en`: Hinweis deutsch, Seite „Passwort ändern“ englisch |
| AK7 „auf Deutsch in Sie-Form“ | bestanden | „Ihr Passwort ist abgelaufen. Bitte vergeben Sie …“ |
| AK7 „auf Englisch englisch“ | bestanden | Test grün, wenn die Sprache vorher feststeht (sonst siehe oben) |
| AK7 „mit eigenem Text der Anwendung deren Text“ | bestanden | Test nutzt nur `addLines`; eigene Probe mit echter Datei `vendor/userauth/de/password.php` über den `FileLoader`: eigener Text kommt, übrige Schlüssel bleiben aus dem Paket |
| Regel „Die Anwendung kann ihn über ihre Sprachdateien ersetzen“ | bestanden | dieselbe Probe |
| AK6 „steht der Hinweis genau einmal darauf“ – `include.message` mit und ohne `warning` | bestanden | `PasswortAbgelaufenHinweisTest`, beide Fälle |
| AK6 „ohne `warning` in der Sitzung erscheint kein Hinweis“ | bestanden | derselbe Test, zweiter Aufruf |
## Sicherheit
Keine neue Angriffsfläche: fester Schlüssel ohne Nutzereingabe, Ausgabe in `password/edit.blade.php` escaped. Umleitung unverändert.
## Regressionen
Alle grün: `PasswortAbgelaufenHinweisTest` (5), `Nachbesserung/PostRoutenTest` (18), `Anmeldung/VorpruefungenNebenSanctumTest` (18), `EnglischeErfolgsmeldungenTest` (5), Host `tests/Feature/WebMiddlewareIntegrationTest` (2). Volle Suite nicht gelaufen (laut Auftrag danach). In `laravel-2026-12-25.log` keine ERROR-Einträge.
## Funde: 1 muss, 2 sollte, 1 kann
- muss: Der Hinweis wird übersetzt, bevor eine an `web` angehängte Sprach-Middleware läuft — `MiddlewarePrioritaet::einordnen()` zieht `EnforcePasswordPolicy` vor `SubstituteBindings`, angehängte Middlewares ohne Priorität laufen danach (Reihenfolge in der Probe: `EnforcePasswordPolicy > TwoFactorMiddleware > SubstituteBindings > Sprache`). Gegenprobe mit der Sprach-Middleware vor `EnforcePasswordPolicy`: Hinweis englisch. So eingebunden in `consentlaw.eu/bootstrap/app.php:44-46` (`web(append: [SetLocale…])`); dort nur gelesen, nicht ausgeführt, Passwortablauf ist im Standard aus. Einstufung setzt voraus, dass „Sprache der Anwendung“ die für die Person aktive Sprache meint; ist nur `app.locale` gemeint, gehört die Einschränkung in Spec und README.
- sollte: Der Ersetzungstest prüft `addLines`, nicht den dokumentierten Weg über eine Sprachdatei — `PasswortAbgelaufenHinweisTest::test_anwendung_ersetzt_den_hinweis_ueber_ihre_sprachdatei`.
- sollte (außerhalb der Spec, Altbestand): Dieselbe Seite hat festen deutschen Text in Du-Form („Hier kannst du dein persönliches Passwort …“) — `src/Resources/views/password/edit.blade.php`.
- kann (Altbestand, nur gelesen): Bei `userauth.view = ressources` zeigt der Sprachpfad auf `resources/Resources/lang/…`, veröffentlicht wird nach `resources/lang/…`; keine gefundene `config/userauth.php` setzt den Wert — `UserAuthServiceProvider.php:463`.
## Neue Tasks: keine (laut Auftrag)
## Fazit: nicht freigegeben

## Behebung (Moderator)
- muss behoben: 8e724f3 (Hinweis wird beim Anzeigen der Seite übersetzt, AK7), geprüft mit eigenem Test, kein zweites Review.
- sollte „Du-Text auf der Seite“: ebenfalls 8e724f3 (AK8).
