# Spec: Login-Drosselung zählt je Konto (#2608)

## Ziel
Die Login-Drosselung (`ThrottlesLogins`, 5 Fehlversuche je Minute) lässt sich nicht mehr umgehen, indem man die Kennung so abwandelt, dass die Datenbank sie trotzdem dem echten Konto zuordnet.

## Befund (2026-12-04, MariaDB, Kollation `utf8mb4_unicode_ci`)
Die Suche des Kontos vergleicht in der Datenbank, die Drosselung vergleicht den eingegebenen Text (`Str::lower(trim(…))|IP`). Die Kollation setzt gleich, was der Text unterscheidet: angehängtes oder eingeschobenes U+200B (Zero-Width), U+00AD (weiches Trennzeichen), U+00A0 am Ende, Akzente (`máx` = `max`), Vollbreite (`ｍ` = `m`), `ß` = `ss`. Jede Variante bekommt einen eigenen Zähler → unbegrenztes Passwortraten gegen ein Konto. Bereinigen der Eingabe allein reicht nicht (Akzente, Vollbreite, ß hängen an der Kollation).

## Lösung
Gibt es zur Kennung genau ein Konto (gleiche Suche wie die Anmeldung, `KontoZurKennung`, alle drei Modi), zählt die Drosselung nach dem Schlüssel dieses Kontos und der IP. Ohne eindeutiges Konto bleibt der bisherige Schlüssel aus der Kennung (inkl. Hash bei Überlänge, #2609).

**Modus `email` mit mehrfach vergebener E-Mail (#2768):** Hat der Host den Unique-Index auf `users.email` entfernt und gehören mehrere Konten zur Kennung, zählt die Drosselung nach dem Konto, das die Anmeldung (User-Provider des Guards, `retrieveByCredentials`) für diese Kennung wählen würde, und der IP. Damit teilen sich auch hier kollationsgleiche Schreibvarianten einen Zähler. Findet auch der Provider kein Konto, bleibt der Schlüssel aus der Kennung. Modi `benutzername` und `beides` unverändert; mit Unique-Index (Standard-Migration) ändert sich nichts.

## Akzeptanzkriterien
- **AK1** Gegeben ein Konto und `anmeldung_per = email`, wenn von einer IP 5 falsche Anmeldungen mit Varianten der Kennung kommen, die die Datenbank demselben Konto zuordnet (U+200B angehängt/eingeschoben, Akzent, Vollbreite), dann ist der 6. Versuch – auch mit der normalen Kennung und richtigem Passwort – gesperrt (429/Fehler `auth.throttle`), Nachweis gegen MariaDB.
- **AK2** Wie AK1 für `anmeldung_per = benutzername`, Nachweis gegen MariaDB.
- **AK3** Wie AK1 für `anmeldung_per = beides` (Varianten von Benutzername und von E-Mail zählen auf dasselbe Konto), Nachweis gegen MariaDB.
- **AK4** Gegeben eine erfolgreiche Anmeldung, dann ist der Zähler des Kontos für diese IP geleert (wie bisher).
- **AK5** Gegeben eine Kennung ohne eindeutiges Konto (unbekannt; mehrdeutig nur in den Modi `benutzername`/`beides`, für `email` siehe AK7), dann zählt die Drosselung wie bisher je Kennung und IP; Antwort und Text sind dieselben wie bei bekanntem Konto (keine Kontenaufzählung).
- **AK6** Gegeben `POST /login` mit ungültigem UTF-8 in der Kennung gegen MariaDB, dann bricht die Anfrage nicht mit 500 ab (Validierungsfehler oder Fehlversuch).
- **AK7** Gegeben `anmeldung_per = email`, kein Unique-Index auf `users.email` und zwei Konten mit derselben E-Mail, wenn von einer IP 5 falsche Anmeldungen mit Varianten dieser E-Mail kommen, die die Datenbank derselben E-Mail zuordnet (U+200B angehängt/eingeschoben, Akzent, Vollbreite), dann ist der 6. Versuch – auch mit der normalen Schreibweise und richtigem Passwort des Kontos, das die Anmeldung wählt – gesperrt (Fehler `auth.throttle`), Nachweis gegen MariaDB (#2768).

## Prüfauftrag ohne Codeänderung
- Limiter je IP: `POST /login` hat keinen eigenen Limiter je IP (nur `kennung|ip` aus `ThrottlesLogins`). Wechselnde Kennungen für **verschiedene** Konten werden also nicht gebremst. Ein zusätzlicher Limiter je IP ändert Verhalten für alle Apps (NAT, Büros) → eigener Task als Option mit sicherem Standard, hier nicht gebaut.

## Nicht-Ziele
- Kein Limiter je IP (s. o.), keine Änderung an Passkey-, OIDC- oder Social-Login, keine Migration, keine Änderung der Kollation.

## Version
4.7.5 (Patch: Sicherheitsfix, Standardverhalten für ehrliche Nutzer gleich).
