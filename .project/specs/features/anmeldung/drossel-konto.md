<!-- spec-status: ungeprueft -->
# Login-Drosselung je Konto

## Zweck
Die Login-Drosselung (`ThrottlesLogins`, 5 Fehlversuche je Minute) lässt sich nicht umgehen, indem man die Kennung so abwandelt, dass die Datenbank sie trotzdem dem echten Konto zuordnet (#2608, #2768).

## Daten
- Benutzer (`users`), Kennung je nach `userauth.anmeldung_per` (`email`, `benutzername`, `beides`).

## Regeln
- Hintergrund: Die Suche des Kontos vergleicht in der Datenbank, die Drosselung früher den eingegebenen Text (`Str::lower(trim(…))|IP`). Eine Kollation wie `utf8mb4_unicode_ci` setzt gleich, was der Text unterscheidet: angehängtes oder eingeschobenes U+200B (Zero-Width), U+00AD (weiches Trennzeichen), U+00A0 am Ende, Akzente (`máx` = `max`), Vollbreite (`ｍ` = `m`), `ß` = `ss`. Bereinigen der Eingabe allein reicht nicht.
- Gibt es zur Kennung genau ein Konto (gleiche Suche wie die Anmeldung, `KontoZurKennung`, alle drei Modi), zählt die Drosselung nach dem Schlüssel dieses Kontos und der IP. Ohne eindeutiges Konto bleibt der Schlüssel aus der Kennung (inkl. Hash bei Überlänge, #2609).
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

## Offene Punkte
