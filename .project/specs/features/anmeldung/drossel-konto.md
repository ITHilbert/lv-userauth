<!-- spec-status: ungeprueft -->
# Login-Drosselung je Konto

## Zweck
Die Login-Drosselung (`ThrottlesLogins`, 5 Fehlversuche je Minute) lässt sich nicht umgehen, indem man die Kennung so abwandelt, dass die Datenbank sie trotzdem dem echten Konto zuordnet (#2608, #2768).

## Daten
- Benutzer (`users`), Kennung je nach `userauth.anmeldung_per` (`email`, `benutzername`, `beides`).

## Regeln
- Hintergrund: Die Suche des Kontos vergleicht in der Datenbank, die Drosselung früher den eingegebenen Text (`Str::lower(trim(…))|IP`). Eine Kollation wie `utf8mb4_unicode_ci` setzt gleich, was der Text unterscheidet: angehängtes oder eingeschobenes U+200B (Zero-Width), U+00AD (weiches Trennzeichen), U+00A0 am Ende, Akzente (`máx` = `max`), Vollbreite (`ｍ` = `m`), `ß` = `ss`. Bereinigen der Eingabe allein reicht nicht.
- Gibt es zur Kennung genau ein Konto (gleiche Suche wie die Anmeldung, `KontoZurKennung`, alle drei Modi), zählt die Drosselung nach dem Schlüssel dieses Kontos und der IP. Ohne eindeutiges Konto zählt sie nach Kennung (kleingeschrieben, ohne Randleerzeichen, wie vom RateLimiter bereinigt) und IP.
- Der Schlüssel im Cache ist in jedem Fall `userauth-login:` + SHA-256, unabhängig von Länge und Cache-Präfix: Kennung und IP stehen nie im Klartext im Cache (#5220).
- Die Kennung hat in allen drei Modi höchstens 255 Zeichen. Längere lehnt die Validierung ab, vor Kontosuche und Drosselung (#5220).
- Modus `email` mit mehrfach vergebener E-Mail (#2768): Hat der Host den Unique-Index auf `users.email` entfernt und gehören mehrere Konten zur Kennung, zählt die Drosselung nach dem Konto, das die Anmeldung (User-Provider des Guards, `retrieveByCredentials`) wählen würde, und der IP. Findet auch der Provider kein Konto, bleibt der Schlüssel aus der Kennung. Modi `benutzername` und `beides` unverändert; mit Unique-Index (Standard-Migration) ändert sich nichts.
- `POST /login` hat hier keinen eigenen Limiter je IP; den gibt es als Option, siehe [Login-Limiter je IP](login-limit-ip.md).

## Akzeptanzkriterien
- **AK1** Gegeben ein Konto und `anmeldung_per = email`, wenn von einer IP 5 falsche Anmeldungen mit Varianten der Kennung kommen, die die Datenbank demselben Konto zuordnet (U+200B angehängt/eingeschoben, Akzent, Vollbreite), dann ist der 6. Versuch – auch mit der normalen Kennung und richtigem Passwort – gesperrt (429/Fehler `auth.throttle`), Nachweis gegen MariaDB.
- **AK2** Wie AK1 für `anmeldung_per = benutzername`, Nachweis gegen MariaDB.
- **AK3** Wie AK1 für `anmeldung_per = beides` (Varianten von Benutzername und von E-Mail zählen auf dasselbe Konto), Nachweis gegen MariaDB.
- **AK4** Gegeben eine erfolgreiche Anmeldung, dann ist der Zähler des Kontos für diese IP geleert (wie bisher).
- **AK5** Gegeben eine Kennung ohne eindeutiges Konto (unbekannt; mehrdeutig nur in den Modi `benutzername`/`beides`, für `email` siehe AK7), dann zählt die Drosselung wie bisher je Kennung und IP; Antwort und Text sind dieselben wie bei bekanntem Konto (keine Kontenaufzählung).
- **AK6** Gegeben `POST /login` mit ungültigem UTF-8 in der Kennung gegen MariaDB, dann bricht die Anfrage nicht mit 500 ab (Validierungsfehler oder Fehlversuch).
- **AK7** Gegeben `anmeldung_per = email`, kein Unique-Index auf `users.email` und zwei Konten mit derselben E-Mail, wenn von einer IP 5 falsche Anmeldungen mit Varianten dieser E-Mail kommen, die die Datenbank derselben E-Mail zuordnet (U+200B angehängt/eingeschoben, Akzent, Vollbreite), dann ist der 6. Versuch – auch mit der normalen Schreibweise und richtigem Passwort des Kontos, das die Anmeldung wählt – gesperrt (Fehler `auth.throttle`), Nachweis gegen MariaDB (#2768).
- **AK8** Gegeben der Cache-Store `database` und eine gescheiterte Anmeldung (bekannte oder unbekannte Kennung, alle drei Modi), dann steht in der Cache-Tabelle weder in `key` noch in `value` die Kennung oder die IP im Klartext (#5220).
- **AK9** Gegeben eine Kennung mit mehr als 255 Zeichen (alle drei Modi), wenn sie an `POST /login` geht, dann kommt ein Validierungsfehler am Feld der Kennung, ohne Suche in `users`, ohne Eintrag im Cache und ohne Fehlversuch im Audit-Log; genau 255 Zeichen werden normal verarbeitet und gezählt (#5220).

## Offene Punkte
