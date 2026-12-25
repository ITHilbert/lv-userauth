# Prüfung: anmeldung-cache-csrf — 2026-12-25
Stand: `04b368b` gegen `main`. Echtlauf: eigener Server und eigenes Chrome mit virtuellem Authenticator, eigene SQLite-DB, Cache-Store `database`.

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| Regel „zählt die Drosselung nach dem Schlüssel dieses Kontos und der IP“ | bestanden | DrosselKontoTest, DrosselKontoMariaDbTest grün |
| Regel „Ohne eindeutiges Konto zählt sie nach Kennung (kleingeschrieben, ohne Randleerzeichen, wie vom RateLimiter bereinigt) und IP“ | bestanden | DrosselschluesselTest (Schreibweisen teilen einen Zähler; andere Kennung oder IP eigener Zähler) |
| Regel „in jedem Fall `userauth-login:` + SHA-256, unabhängig von Länge und Cache-Präfix“ | bestanden | `throttleKey()` hat nur zwei Ausgänge, beide gehasht; Tests mit Präfix 170, ohne Präfix, `failover` |
| Regel „Längere lehnt die Validierung ab, vor Kontosuche und Drosselung“ | bestanden | `LoginController::login()` ruft `validateLogin()` zuerst; Test zählt Abfragen auf `users` |
| AK4 „dann ist der Zähler des Kontos für diese IP geleert“ | bestanden | DrosselKontoTest `test_ak4_…`, DrosselschluesselTest (langes Präfix) |
| AK5 „zählt die Drosselung wie bisher je Kennung und IP“ | bestanden | DrosselKontoTest `test_ak5_…` (unbekannt, mehrdeutig) |
| AK5 „Antwort und Text sind dieselben wie bei bekanntem Konto“ | bestanden | DrosselKontoTest; Echtlauf: bekannt und unbekannt gleiche Meldung |
| AK6 „bricht die Anfrage nicht mit 500 ab“ | bestanden | DrosselKontoMariaDbTest `test_ak6_…`, alle Modi |
| AK7 „ist der 6. Versuch … gesperrt (Fehler `auth.throttle`), Nachweis gegen MariaDB“ | bestanden | DrosselKontoMariaDbTest `test_ak7_…` |
| AK8 „weder in `key` … die Kennung oder die IP im Klartext“ | bestanden | DrosselschluesselTest `test_ak8_…` (alle Modi, bekannt/unbekannt, auch nach Sperre); Echtlauf Modus `email`: nur Hash-Schlüssel, 0 Treffer |
| AK8 „noch in `value`“ | bestanden | wie oben; Werte sind Zähler und Zeitstempel |
| AK9 „dann kommt ein Validierungsfehler am Feld der Kennung“ | bestanden | DrosselschluesselTest `test_ak9_…` (ASCII und Multibyte, alle Modi); Echtlauf mit 256 Zeichen |
| AK9 „ohne Suche in `users`“ | bestanden | Query-Log leer, Gegenprobe mit 255 Zeichen nicht leer |
| AK9 „ohne Eintrag im Cache“ | bestanden | Test; Echtlauf: Zeilenzahl bleibt bei 10 |
| AK9 „ohne Fehlversuch im Audit-Log“ | bestanden | AuditLogLaengeTest `test_ak9_…`; im Echtlauf nicht geprüft (Audit-Log im Host aus) |
| AK9 „genau 255 Zeichen werden normal verarbeitet und gezählt“ | bestanden | DrosselschluesselTest `test_ak1_ak9_…`, AuditLogLaengeTest, DrosselschluesselMariaDbTest; Echtlauf: zwei neue Zeilen |
| AK14 „enthält das Formular … das Feld `_token`“ | bestanden | PasskeyVerwaltungTest `test_ak14_…`, Echtlauf, beide Themes |
| AK14 „`method="POST"` mit `action` auf `userauth.passkey.register`“ | bestanden | wie oben |
| AK14 „ohne JavaScript gelangt das Token nicht in die URL“ | bestanden | Chrome mit abgeschaltetem JavaScript: Absenden geht per POST, URL `/passkey/register` ohne Parameter, beide Themes |
| AK14 „das Hinzufügen über `passkey.js` funktioniert unverändert“ | bestanden | Chrome, beide Themes: 403, Bestätigung 204, Optionen 200, Registrierung 201, Passkey in der Liste |
| AK8 (Passkey) „zeigt die Seite eine Passwortabfrage …, sendet die Bestätigung und wiederholt danach das Hinzufügen einmal“ | bestanden | derselbe Browserlauf; `passkey-bestaetigung.test.mjs` 10/10 |
| AK8 (Passkey) „zusätzlich ‚Mit Passkey bestätigen‘“ | bestanden | JS-Test und PasskeyBestaetigungSeiteTest; im Browser nicht ausgelöst |
| AK8 (Passkey) „ein Fehler (422/429) zeigt die übersetzte Meldung, ohne dass ein Passkey entsteht“ | bestanden | JS-Test und Passkey-Tests; im Browser nicht ausgelöst |

## Sicherheit
- Keine weitere Klartext-Stelle in den eigenen Limitern: `LoginLimitJeIp`, Passwort-Link und Registrierungs-Link hashen ihren Schlüssel.
- CSRF: Token im Formular, `passkey.js` nutzt weiter das Meta-Tag. Rechte, Mandanten, Mass-Assignment: nicht berührt.

## Regressionen
Alle grün, je ein Lauf:
- 68: DrosselschluesselTest, DrosselschluesselFailoverTest, AuditLogLaengeTest, LoginLimitJeIpTest, AuditLogListenerTest
- 15 (MariaDB): DrosselKontoMariaDbTest, DrosselschluesselMariaDbTest
- 240: Passkey/ (Ordner), AnmeldungPerLoginTest, AnmeldungPerReadmeTest, LoginBootstrapKennungFehlerTest, KernDokuTest, PasswordLoginTwoFactorTest
- 113: DrosselKontoTest, AuditLogStrictModeTest, GeloeschteEmailTest, SocialImpersonateTest, ThemeFallbackTest
- `node --test tests/js/passkey-bestaetigung.test.mjs`: 10; Pint auf den geänderten PHP-Dateien (ohne Blade): sauber

## Funde: 0 muss, 1 sollte, 2 kann
- sollte: Alte Klartext-Zeilen aus Versionen bis 5.1.3 bleiben beim Store `database` liegen; der CHANGELOG nennt kein `cache:clear` — `DatabaseStore` löscht abgelaufene Zeilen nur beim Lesen desselben Schlüssels, den das Paket nicht mehr liest (aus dem Code, nicht nachgestellt).
- kann: Ohne JavaScript landet der Nutzer nach dem Absenden auf einer 422-Antwort von `/passkey/register` statt auf der Verwaltungsseite; die Spec verlangt nur den Schutz des Tokens.
- kann: Bei 256 Zeichen erscheint im Host (deutsch) „The email field must not be greater than 255 characters.“; dem Host fehlen deutsche Validierungstexte, die Spec verlangt keinen Text.

## Neue Tasks: #5232 Anmeldung/Datenschutz – Nacharbeit aus Review anmeldung-cache-csrf: Hinweis auf alte Klartext-Zeilen im Cache
## Fazit: freigegeben
