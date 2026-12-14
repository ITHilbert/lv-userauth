# Prüfung: registrierung-erster-3320 — 2026-12-13
Branch `task/registrierung-erster-3320` (a14ff3e) gegen `main`, Spec `.project/specs/features/registrierung/registrierung-erster.md`.
Tests aus dem Host-Root: `vendor/bin/phpunit -c packages/userauth/phpunit.xml.dist --bootstrap vendor/autoload.php <datei>`.

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| AK1 „Login-Seite … zeigt (beide Themes) den Link zum Anlegen des ersten Kontos“ | bestanden | `RegistrierungErsterTest::test_ak1_*` (DataProvider tailwind/bootstrap) grün; Views `login/{tailwind,bootstrap}.blade.php` zeigen `erster_link` bei `$registrierungErster` |
| AK1 „und `GET /register` zeigt das Formular mit dem Hinweis, dass das Konto Administrator wird“ | bestanden | test_ak1 grün; Composer jetzt auch an `registrierung.formular.*`, Hinweis `erster_hinweis` in beiden Formular-Views |
| AK2 „genau ein Konto“ | bestanden | test_ak2 grün (`users`-Count 1) |
| AK2 „es hat die Rolle `admin`“ (auch bei gesetztem `USERAUTH_REGISTRATION_ROLE`) | bestanden | test_ak2 mit DataProvider `role` grün; Code nimmt `rolleZumSchluessel(Rolle::NAME_ADMIN)` |
| AK2 „ist bestätigt“ | bestanden | test_ak2: `email_verified_at` nicht null |
| AK2 „es ging keine Mail hinaus“ | bestanden | test_ak2 mit Gegenprobe (im Modus `alle` geht Mail hinaus → Abfangen greift) |
| AK2 „der Benutzer ist mit diesem Konto angemeldet“ | bestanden | test_ak2 `assertAuthenticatedAs`; `SessionGuard::login()` erneuert die Sitzungs-ID (keine Session-Fixation) |
| AK2 „wird auf `redirect_after_login` weitergeleitet“ | bestanden | test_ak2 `assertRedirect(ZIEL_NACH_LOGIN)`; `redirect()->intended()` wie LoginController |
| AK2 „danach antwortet `/register` mit 404“ | bestanden | test_ak2: GET und POST nach Abmelden 404, Count bleibt 1 |
| AK3 „es gibt einen Benutzer (auch nur einen gelöschten) … `/register` (GET oder POST) … 404“ | bestanden | test_ak3 (aktiv/gelöscht) grün; `gibtEsKonten()` ohne Scopes |
| AK3 „oder eine der Bestätigungsrouten … 404“ | bestanden | test_ak3 grün; Middleware `EnsureRegistrationEnabled` liegt auf der ganzen `register`-Gruppe (web.php:135) |
| AK3 „und die Login-Seite zeigt keinen Link zur Registrierung“ | bestanden | test_ak3 grün |
| Randfall „Konto per Seeder oder Admin angelegt, während `erster` gesetzt ist → ab dann zu“ | bestanden | `test_ak3_direkt_angelegter_benutzer_schliesst_den_modus_zur_laufzeit` grün |
| AK4 „genau ein Konto“ | bestanden | `RegistrierungErsterMariaDbTest` lief echt gegen Wegwerf-MariaDB (nicht übersprungen, 66 Assertions, 3 Runden × 8 Prozesse per fork). Mutationsprobe (Sperren entfernt, nur `exists()`-Prüfung in der Transaktion): Test rot „Runde 1: … 2 is identical to 1“ → der Test weist die Sperre wirklich nach |
| AK4 „keine der beiden Anfragen endet mit einem Serverfehler“ | bestanden | MariaDB-Test verlangt je Prozess 302 oder 404 und genau ein 302; Unterlegene: Sperre auf der Rollenzeile, danach `FOR UPDATE`-Lesen sieht das Konto → null → 404; Deadlock/Lock-Timeout/Unique → null |
| AK5 „`alle` (auch `true` oder `"1"`) … Rolle aus `USERAUTH_REGISTRATION_ROLE`“ | bestanden | test_ak5 (DataProvider) grün |
| AK5 „Bestätigungsmail“ | bestanden | test_ak5 grün |
| AK5 „nicht angemeldet“ | bestanden | test_ak5 grün |
| AK5 „auch, wenn die Tabelle leer ist“ | bestanden | test_ak5 läuft mit leerer Tabelle; Controller wählt die Stufe aus der Config, `alle` kippt nie in `erster` |
| AK6 „`aus`, `false`, leer, nicht gesetzt oder ein unbekannter Wert (z. B. `"erste"`) … 404“ | bestanden | test_ak6 (DataProvider) grün; bisherige `RegistrierungTest` (136) grün |
| AK7 „`passwort_login = nie` … bleibt die Registrierung zu (404“ | bestanden | test_ak7 grün |
| AK7 „kein Link)“ | bestanden | test_ak7 grün |
| AK8 „entsteht kein Konto“ | bestanden | test_ak8 grün (Count 0, mit Gegenprobe) |
| AK8 „meldet einen Konfigurationsfehler (`RegistrierungFalschKonfiguriertException`, Text nennt die fehlende Rolle `admin`)“ | bestanden | test_ak8 grün |
| AK9 „`UsersTableSeeder` … (auch unter `.lan`/localhost) … legt er kein Konto an“ | bestanden | `UsersTableSeederErsterTest` (3) grün |
| Lösung „meldet, dass das erste Konto über `/register` entsteht“ | bestanden | Seeder-Test prüft die Ausgabe (`…_nennt_register`) |
| AK10 „entsteht kein Konto“ | bestanden | test_ak10 (2 Fälle) grün |
| AK10 „und der Fehler steht am Feld (wie bei `alle`)“ | bestanden | test_ak10 grün |
| Lösung „Audit: Event `KontoRegistriert` wie bei der normalen Registrierung“ | teilweise | im Code (`ErstesKontoAnlegen::handle`), kein Test |
| Lösung „zusätzlich ein Log-Eintrag (Stufe `notice`) mit Konto-ID“ | teilweise | im Code (nur `nutzer_id`, keine E-Mail im Log), kein Test |
| Lösung „Werte lesen: `alle` … `"on"`, `"yes"`, `"alle"` (Groß-/Kleinschreibung und Leerzeichen egal)“ | bestanden | `RegistrierungsModus::ausWert` + AK5/AK6-DataProvider |
| Nicht-Ziel „Keine IP-Prüfung im Paket“ / „Kein Artisan-Befehl“ | bestanden | Diff enthält beides nicht |
| Randfall „Social-Registrierung … nicht betroffen“ | bestanden | Social-Code im Diff unverändert |
| Version „4.9.0“ | bestanden | CHANGELOG 4.9.0 |

## Sicherheit
- **Admin nach dem ersten Konto?** Der Pfad `erster` im Controller ist nur hinter `EnsureRegistrationEnabled` erreichbar, die zur Request-Zeit `gibtEsKonten()` (ohne Scopes, inkl. Soft Delete) prüft; zusätzlich prüft das Anlegen in der Transaktion erneut mit Sperre. Der Controller nimmt die Stufe aus der Config, damit eine verlorene Anfrage nicht in `alle` kippt. Im Modus `alle` bleibt `admin`/`dev` als Registrierungsrolle gesperrt (unverändert). Kein Weg zu einem zweiten Konto oder Admin gefunden.
- **Nebenläufigkeit MariaDB:** `SELECT … FOR UPDATE` auf die vorhandene Rollenzeile serialisiert alle Anlagen unabhängig von Isolationsstufe; das anschließende sperrende Lesen auf `users` liest den letzten committeten Stand. Per Mutationsprobe belegt (s. AK4).
- **Code nur wegen Testaufbau (gefragt):** ja – `EloquentRegistrierungsKonten::inTransaktion()` mit dem Sonderfall `transactionLevel() === 0 && getPdo()->inTransaction()`. Ursache: `RegistrierungHilfen::neuStarten()` setzt die PDO aus der RefreshDatabase-Transaktion in eine frische Connection (Level 0). Mutationsprobe ohne Sonderfall: 4 Tests in `RegistrierungErsterTest` mit 500 „cannot start a transaction within a transaction“. Im Betrieb praktisch unerreichbar und dann harmlos (Sperren gelten in der äußeren Transaktion) → **sollte**, kein Sicherheitsfehler.
- Mass-Assignment: `forceFill` mit festen Feldern aus `validated()`; Escaping: Views nur `@lang`/`{{ route() }}`; CSRF und `guest`, Throttle `userauth-registrieren` bleiben auf POST; Log ohne Passwort/E-Mail; `#[\SensitiveParameter]` am Passwort.
- **Verhalten für Apps mit false/true/nicht gesetzt:** unverändert (`false`/null/"" → aus, `true`/`1`/`"1"` → alle; env() wandelt "true"/"false"). Geändert nur für frühere „wahre“ Fremdtexte (z. B. `ja`, `2`) → jetzt aus, so von der Spec gewollt. Nutzende Apps geprüft: `start.lan`, `newLV`, `upload` setzen `USERAUTH_REGISTRATION=false`, sonst keine Belegung gefunden.

## Regressionen
- `tests/Feature/Registrierung/RegistrierungErsterTest.php` — OK (30 Tests, 254 Assertions)
- `tests/Feature/Registrierung/RegistrierungErsterMariaDbTest.php` — OK (1 Test, 66 Assertions, MariaDB echt gelaufen)
- `tests/Feature/UsersTableSeederErsterTest.php` — OK (3)
- `tests/Feature/Registrierung/RegistrierungTest.php` — OK (136)
- `tests/Feature/Registrierung/BestaetigungTest.php` — OK (58)
- `tests/Feature/UsersTableSeederTest.php` — OK (58)
- Pint auf geänderte PHP-Dateien: passed. Ganze Suite nicht verlangt.

## Funde: 0 muss, 3 sollte, 1 kann
- sollte: Transaktions-Sonderfall in `EloquentRegistrierungsKonten::inTransaktion()` existiert nur wegen `RegistrierungHilfen::neuStarten()` — Mutationsprobe: ohne ihn 4 Tests rot mit „cannot start a transaction within a transaction“. Testhilfe reparieren, Sonderfall entfernen.
- sollte: Kein Test für Event `KontoRegistriert` und `notice`-Log im Modus `erster` (Spec-Aussage unter „Lösung“).
- sollte: CHANGELOG 4.9.0 „für bestehende Apps ändert sich nichts“ — gilt nicht für frühere beliebige wahre Texte (`ja`, `2`), die jetzt als aus wirken; Satz präzisieren.
- kann: `ErstesKontoAnlegen::handle` liefert `true`, auch wenn `sitzung->nutzer()` null liefert (dann nicht angemeldet, Weiterleitung auf geschützte Seite) — theoretisch, da das Konto gerade angelegt wurde.

## Neue Tasks: #3323 Registrierung – Nacharbeit aus Review registrierung-erster-3320
## Fazit: freigegeben
