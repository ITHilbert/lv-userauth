# Spec: Registrierung – Modus „erster“ (erstes Konto wird Administrator, #3320)

## Ziel
Auf einer frischen Instanz legt Joerg das erste Konto im Browser an (auch vom Tablet), ohne Befehl auf dem Server. Dieses Konto wird Administrator. Danach ist die Registrierung zu.

## Entscheidung (Joerg, Telegram 2026-12-13, Task #3320; Vorschlag aus #2583)
- `USERAUTH_REGISTRATION` (`userauth.registration.enabled`) kennt drei Stufen: `aus` | `erster` | `alle`. Standard bleibt `aus`.
- Das erste Konto wird Administrator. Weil sonst jeder, der eine frische Instanz zuerst erreicht, Administrator würde, ist der Host dabei gesperrt (IP-Sperre auf dem Server, Aufgabe des Admins). Das Paket sichert zusätzlich ab: Der Modus gilt nur beim ausdrücklichen Wert `erster` und schließt sich selbst, sobald die Tabelle `users` eine Zeile hat.

## Lösung
- Wert lesen (`RegistrierungsEinstellungen`, eigener Enum `RegistrierungsModus`):
  - `alle`: `true`, `1`, `"1"`, `"true"`, `"on"`, `"yes"`, `"alle"` (Groß-/Kleinschreibung und Leerzeichen egal). So gelten die bisherigen Einschaltwerte weiter.
  - `erster`: `"erster"`.
  - `aus`: alles andere (`false`, `null`, `""`, `"aus"`, unbekannter Wert, Liste …).
- Modus `erster` ist **offen**, solange die Tabelle `users` keine Zeile hat – gelöschte Zeilen (Soft Delete) zählen mit – und `userauth.passwort_login` nicht `nie` ist. Wie bei `alle` gilt die Registrierung nur im Anmeldemodus `email`. Ist er nicht offen, verhält sich alles wie `aus` (404 auf allen Registrierungsrouten, kein Link).
- Absenden im offenen Modus `erster`: dieselbe Eingabeprüfung wie bisher (Name, E-Mail, Passwort mit Wiederholung, Passwort-Regeln). Das Konto bekommt die Rolle mit dem Schlüssel `admin` (`USERAUTH_REGISTRATION_ROLE` gilt hier nicht), gilt sofort als bestätigt (`email_verified_at` gesetzt, keine Mail), der Benutzer ist danach angemeldet und wird wie nach dem Login weitergeleitet (`userauth.redirect_after_login`).
- Gleichzeitige Anfragen: Prüfen „Tabelle leer“ und Anlegen geschehen so, dass höchstens ein Konto entsteht (Sperre in der Datenbank bzw. atomare Sperre); die unterlegene Anfrage legt nichts an und erhält 404, keinen Serverfehler.
- Formular und Login-Link im Modus `erster` nennen, dass das Konto Administrator wird (Sprachdateien de/en).
- Audit: Event `KontoRegistriert` wie bei der normalen Registrierung; zusätzlich ein Log-Eintrag (Stufe `notice`) mit Konto-ID, dass das erste Konto als Administrator angelegt wurde.
- `UsersTableSeeder` legt im Modus `erster` kein Konto `admin@admin.com` an und meldet, dass das erste Konto über `/register` entsteht.

## Akzeptanzkriterien
- **AK1** Gegeben `erster` ist gesetzt und die Tabelle `users` ist leer, wenn die Login-Seite aufgerufen wird, dann zeigt sie (beide Themes) den Link zum Anlegen des ersten Kontos, und `GET /register` zeigt das Formular mit dem Hinweis, dass das Konto Administrator wird.
- **AK2** Gegeben `erster` ist gesetzt und die Tabelle ist leer, wenn das Formular gültig abgesendet wird, dann gibt es genau ein Konto, es hat die Rolle `admin`, ist bestätigt, es ging keine Mail hinaus, der Benutzer ist mit diesem Konto angemeldet und wird auf `redirect_after_login` weitergeleitet; danach antwortet `/register` mit 404.
- **AK3** Gegeben `erster` ist gesetzt und es gibt einen Benutzer (auch nur einen gelöschten), wenn `/register` (GET oder POST) oder eine der Bestätigungsrouten aufgerufen wird, dann antwortet die Anwendung mit 404, und die Login-Seite zeigt keinen Link zur Registrierung.
- **AK4** Gegeben zwei Anfragen registrieren gleichzeitig das erste Konto, wenn beide fertig sind, dann gibt es genau ein Konto, und keine der beiden Anfragen endet mit einem Serverfehler.
- **AK5** Gegeben `alle` ist gesetzt (auch als `true` oder `"1"`), wenn sich jemand registriert, dann gilt das bisherige Verhalten (Rolle aus `USERAUTH_REGISTRATION_ROLE`, Bestätigungsmail, nicht angemeldet) – auch, wenn die Tabelle leer ist.
- **AK6** Gegeben `aus`, `false`, leer, nicht gesetzt oder ein unbekannter Wert (z. B. `"erste"`) ist gesetzt, wenn `/register` aufgerufen wird, dann antwortet die Anwendung mit 404.
- **AK7** Gegeben `userauth.passwort_login = nie`, wenn `erster` gesetzt und die Tabelle leer ist, dann bleibt die Registrierung zu (404, kein Link).
- **AK8** Gegeben `erster` ist gesetzt und es gibt keine Rolle mit dem Schlüssel `admin`, wenn das Formular abgesendet wird, dann entsteht kein Konto und die Anwendung meldet einen Konfigurationsfehler (`RegistrierungFalschKonfiguriertException`, Text nennt die fehlende Rolle `admin`).
- **AK9** Gegeben `erster` ist gesetzt und die Tabelle ist leer, wenn `UsersTableSeeder` läuft (auch unter `.lan`/localhost), dann legt er kein Konto an.
- **AK10** Gegeben `erster` ist gesetzt und die Tabelle ist leer, wenn das Formular mit ungültiger Eingabe abgesendet wird, dann entsteht kein Konto und der Fehler steht am Feld (wie bei `alle`).

## Randfälle
- Ein Konto wird per Seeder oder Admin angelegt, während `erster` gesetzt ist → ab dann zu (AK3).
- `erster` bleibt nach dem ersten Konto gesetzt → harmlos, Registrierung bleibt zu; README empfiehlt trotzdem, danach auf `aus` zu stellen.
- Social-Registrierung (`USERAUTH_SOCIAL_REGISTRATION`) ist nicht betroffen.

## Nicht-Ziele
- Keine IP-Prüfung im Paket (Sperre des Hosts ist Aufgabe des Servers).
- Keine Änderung an `alle` und `aus` außer dem Lesen der Werte (neu: `"alle"`, `"aus"` als Text).
- Kein Artisan-Befehl zum Anlegen eines Administrators.

## Version
4.9.0 (Minor: neue Stufe, Standard ändert nichts).
