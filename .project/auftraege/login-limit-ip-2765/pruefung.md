# Prüfung: login-limit-ip-2765 — 2026-12-05

Branch `task/login-limit-ip-2765` (userauth), Commits `a7b68d8` (Spec), `b04b490` (Umsetzung 4.8.0). Spec `.project/specs/features/anmeldung/login-limit-ip.md`.

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| Entscheidung „Config-Option `userauth.login_limit_je_ip` (Env `USERAUTH_LOGIN_LIMIT_JE_IP`)“ | bestanden | `src/Config/config.php`: `'login_limit_je_ip' => env('USERAUTH_LOGIN_LIMIT_JE_IP')` |
| „Standard aus (`null`)“ | bestanden | env ohne Standard → `null`; Test `test_ak2_…` Fall „nicht gesetzt“/„null“ grün |
| „Beispielwert 30 Anfragen je Minute“ | bestanden | README (Abschnitt Drosselung + Env-Tabelle) und Config-Kommentar nennen 30 |
| „Minor-Version, README und Changelog“ | bestanden | CHANGELOG `## 4.8.0 – 2026-12-05`, README zwei Stellen; composer.json ohne `version`-Feld (Tag folgt) |
| Lösung „Benannter Limiter `userauth-login-ip` auf `POST /login` (Middleware `throttle:userauth-login-ip`)“ | bestanden | `src/Routes/web.php:118`, `RateLimiter::for('userauth-login-ip', …)` im ServiceProvider |
| „Ist die Option eine ganze Zahl > 0, gilt `Limit::perMinute(<wert>)` je IP“ | bestanden | `filter_var(…, FILTER_VALIDATE_INT, min_range 1)`, `->by(ip)`; Sonde: Env-String `' 30 '` → Header `X-RateLimit-Limit: 30` |
| „sonst (`null`, leer, 0, ungültig) `Limit::none()`“ | bestanden | Test-Datenprovider `optionAus` (nicht gesetzt, null, '', 0, 'abc') je 40 Versuche ohne 429; Sonde zusätzlich `'-5'`, `'1.5'`, `'0'` |
| „die Route verhält sich wie bisher (keine Zählung, keine `X-RateLimit`-Header)“ | teilweise | Im Normalbetrieb bestanden (Sonde: aus → kein `X-RateLimit-Limit`; Branch-Test prüft die Header nicht). Aber: die Route hängt jetzt **auch bei Option aus** an der Registrierung des Limiters – fehlt er (z. B. nach `forgetInstance(RateLimiter::class)`), wirft Laravel `MissingRateLimiterException` → POST /login 500 (Sonde). Damit 32 bestehende Tests rot, s. Regressionen |
| „Gezählt wird jede Anfrage an `POST /login` (auch erfolgreiche)“ | bestanden | `test_ak1_nach_dem_limit_meldet_auch_ein_gueltiges_konto_nicht_an` grün; Code zählt vor dem Controller ohne Unterscheidung |
| AK1 „Gegeben `= 30`, wenn von einer IP 31 Login-Versuche mit verschiedenen Kennungen in einer Minute kommen“ | bestanden | `test_ak1_der_31_versuch_einer_ip_wird_mit_429_abgewiesen`: 30× kein 429 (Gegenprobe), Zeit eingefroren |
| AK1 „dann wird der 31. mit 429 abgewiesen“ | bestanden | derselbe Test, 31. → 429; jede Kennung eigen, 429 kann nicht aus `ThrottlesLogins` stammen |
| AK2 „Gegeben die Option ist nicht gesetzt (`null`), wenn … mehr als 30 Versuche …, dann wird keiner mit 429 abgewiesen“ | bestanden | `test_ak2_ohne_option_wird_kein_versuch_mit_429_abgewiesen` (40 Versuche, alle 302) grün |
| AK2 „(Verhalten wie bisher …)“ | nicht bestanden | Bisher hing POST /login an keinem benannten Limiter; jetzt 500 statt Login, sobald der Limiter in der RateLimiter-Instanz fehlt – auch bei Option aus. Bestehende Drossel-Tests (`DrosselHilfen::cacheInDatenbank`) treffen genau das |
| AK2 „die Drosselung je Konto/Kennung aus `ThrottlesLogins` bleibt unverändert“ | teilweise | `test_ak2_drosselung_je_kennung_greift_weiter_vor_dem_ip_limit` grün (nur bei Option 30, nur `gesperrt()`); die eigentlichen Regressionstests der Drosselung je Konto/Kennung (`DrosselschluesselTest`, `DrosselKontoMariaDbTest`, `DrosselschluesselMariaDbTest`, `DrosselschluesselFailoverTest`) sind rot |
| AK3 „Gegeben die Option ist gesetzt, wenn eine andere IP Login-Versuche sendet, dann zählt sie getrennt (der Zähler gilt je IP)“ | bestanden | `test_ak3_eine_andere_ip_zaehlt_getrennt`: IP 1 gedrosselt, IP 2 hat volle 30 und eigenes 429 beim 31. |
| Nicht-Ziel „Kein Limiter je IP für Passkey-, OIDC- oder Social-Login“ | bestanden | Diff ändert nur die Route `POST login`; Passkey/OIDC-Routen unverändert (`throttle:30,1` wie bisher) |
| Nicht-Ziel „Keine Änderung an `ThrottlesLogins` und keine eigene Fehlerseite für 429“ | bestanden | Diff berührt weder `ThrottlesLogins` noch Views |
| Ziel „Standard aus ohne Verhaltensänderung für bestehende Apps“ | teilweise | In nutzenden Apps (14 laut `composer.lock`) kein Test mit `forgetInstance(RateLimiter…)` gefunden; im Normalbetrieb kein Unterschied. Die neue harte Abhängigkeit auf den registrierten Limiter bleibt aber auch bei Option aus bestehen |

## Sicherheit
- Kein Mass-Assignment, keine Ausgabe von Nutzereingaben, keine Mandantenfragen im Diff.
- Schlüssel des Limiters: Laravel präfixt benannte Limiter mit `md5(name.key)` → kein gemeinsamer Zähler mit den anderen `userauth-*`-Limitern.
- IP über `$request->ip()`: hinter Proxy ohne `TrustProxies` zählen alle Nutzer auf die Proxy-IP. README warnt nur vor NAT/Büros, nicht vor Reverse-Proxy ohne vertrauenswürdige Proxys → **kann** (Doku).
- Ausfall-Verhalten: fehlt der Limiter, sperrt die Route alle Anmeldungen (500) – siehe muss-Fund.

## Regressionen
- `tests/Feature/Haertung/LoginLimitJeIpTest.php`: 9 grün (77 Assertions).
- Login-bezogene Dateien (alle Testdateien mit `post('/login'`, `->anmelden(` oder `DrosselHilfen`): `Feature/Anmeldung`, `AuditLogLaengeTest`, `DrosselKontoMariaDbTest`, `DrosselKontoTest`, `DrosselschluesselFailoverTest`, `DrosselschluesselMariaDbTest`, `DrosselschluesselTest`, `Nachbesserung/PostRoutenTest`, `Oidc`, `Passkey`, `PasswordLoginTwoFactorTest`, `Registrierung`, `Haertung`:
  - Lauf 1: **32 rot**, 957 grün.
  - Lauf 2 (nach Rot): `DrosselschluesselTest` allein 15/15 rot; übrige Dateien 17 rot (`DrosselKontoMariaDbTest` 9, `DrosselschluesselMariaDbTest` 4, `DrosselschluesselFailoverTest` 4), 957 grün.
  - Ursache (Sonde `LoginLimitForgetSondeTest` im Scratchpad): `DrosselHilfen::cacheInDatenbank()` ruft `$this->app->forgetInstance(RateLimiter::class)`; die neue Instanz kennt `userauth-login-ip` nicht mehr → `ThrottleRequests` wirft `MissingRateLimiterException` → POST /login 500, der Controller schreibt keine Drosselschlüssel. Auf `main` hat POST /login keinen benannten Limiter, die Tests liefen dort (zuletzt gemergt mit 4.7.5).
- Pint auf die geänderten Dateien: bestanden.
- Ganze Suite nicht gelaufen (kein `SUITE: ja`).

## Funde: 1 muss, 1 sollte, 1 kann
- muss: 32 bestehende Tests rot (`DrosselschluesselTest` 15, `DrosselKontoMariaDbTest` 9, `DrosselschluesselMariaDbTest` 4, `DrosselschluesselFailoverTest` 4). Ursache: `throttle:userauth-login-ip` setzt den registrierten Limiter auch bei Option aus voraus; nach `forgetInstance(RateLimiter::class)` (in `tests/Support/DrosselHilfen.php:29`, `DrosselschluesselTest.php:209` u. a.) antwortet POST /login mit 500 (`MissingRateLimiterException`). Verletzt auch „Verhalten wie bisher“ (AK2) für diesen Fall. Lösung offen (Coder): Tests den Limiter nach dem Zurücksetzen neu registrieren lassen oder die Middleware nur bei aktiver Option anhängen bzw. robust registrieren – Entscheidung mit Begründung, danach die vier Dateien grün.
- sollte: Spec-Aussage „keine `X-RateLimit`-Header“ bei Option aus hat keinen Test im Branch (nur per Sonde bestätigt) — `LoginLimitJeIpTest` prüft Header nicht.
- kann: README-Hinweis zur Drosselung je IP um Reverse-Proxy/`TrustProxies` ergänzen (sonst teilen sich hinter einem Proxy alle Nutzer einen Zähler).

## Neue Tasks: keine
Dashboard-Werkzeuge (`task-search-tool`, Task anlegen) standen dem Reviewer in dieser Sitzung nicht zur Verfügung; der sollte-Fund ist klein und gehört in die Nacharbeit dieses Branches.

## Fazit: nicht freigegeben

---

# Prüfung: login-limit-ip-2765 — 2026-12-05 (Nachprüfung seit f42b5ae)

Hinweis zum Bezug: `f42b5ae` ist selbst der Fix-Commit (Branch-Spitze); die erste Prüfung galt `b04b490`. Geprüfter Fix-Diff daher `b04b490..f42b5ae` (`4cf296a` Spec, `f42b5ae` Code/Tests/Doku). **Volles Review**, weil die Spec seit der ersten Prüfung geändert wurde (Lösung neu: eigene Middleware statt benanntem Limiter; neues AK4) und der Fix eine neue Klasse (`src/Http/Middleware/LoginLimitJeIp.php`) bringt.

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| Entscheidung „Config-Option `userauth.login_limit_je_ip` (Env `USERAUTH_LOGIN_LIMIT_JE_IP`)“ | bestanden | `src/Config/config.php` unverändert seit Prüfung 1 |
| „Standard aus (`null`)“ | bestanden | `env()` ohne Standard; `test_ak2_…` Fall „nicht gesetzt“ grün |
| „Beispielwert 30 Anfragen je Minute“ | bestanden | README und Config-Kommentar nennen 30 |
| „Minor-Version, README und Changelog“ | bestanden | CHANGELOG `4.8.0` jetzt mit „Middleware `LoginLimitJeIp`“; README angepasst |
| Lösung „Eigene Middleware des Pakets auf `POST /login` (`LoginLimitJeIp`)“ | bestanden | `src/Routes/web.php:119` `->middleware(LoginLimitJeIp::class)`; Limiter `userauth-login-ip` aus dem ServiceProvider entfernt, kein Rest (`grep` in `src`, `tests`) |
| „Sie liest die Option zur Anfragezeit“ | bestanden | `limit()` ruft `config()` in `handle()`; Tests setzen die Option per `config()->set` nach dem Boot und wirken |
| „Ist sie eine ganze Zahl > 0, zählt sie je IP mit dem Cache-RateLimiter“ | bestanden | `app(Illuminate\Cache\RateLimiter)`, `hit`/`tooManyAttempts`; AK1/AK3-Tests grün; Sonde: Option als String `'3'` greift |
| „(Schlüssel mit Präfix `userauth-login-ip:` …)“ | bestanden | Schlüssel `userauth-login-ip:` + SHA-256 der IP; Sonde liest Zähler unter genau diesem Schlüssel (1 nach einem Versuch) |
| „… Zeitfenster 60 s)“ | bestanden | Sonde (Limit 3, Zeit eingefroren): 4. Versuch 429, nach 59 s weiter 429, nach 61 s 302. Kein Branch-Test dafür → sollte |
| „antwortet ab Überschreitung mit 429 (`ThrottleRequestsException`, …)“ | bestanden | `test_ak1_der_31_…` grün; Code wirft `ThrottleRequestsException` |
| „… Header `Retry-After`)“ | bestanden | Sonde: 429 trägt `Retry-After: 60`. Kein Branch-Test dafür → sollte |
| „sonst (`null`, leer, 0, ungültig) reicht sie die Anfrage unverändert weiter“ | bestanden | Datenprovider `optionAus` (nicht gesetzt, null, '', 0, 'abc') je 40 Versuche ohne 429 grün; Sonde `true` → 5× 302 (README: „`true` gilt als aus“, `is_bool`-Zweig) |
| „– keine Zählung“ | bestanden | Code: Rückgabe vor jedem `hit`; Sonde `true`: kein 429 |
| „keine `X-RateLimit`-Header“ | bestanden | `test_ak4_ohne_option_traegt_die_antwort_keine_ratelimit_header` grün (`assertHeaderMissing` Limit/Remaining) |
| „Gezählt wird jede Anfrage an `POST /login` (auch erfolgreiche)“ | bestanden | `test_ak1_nach_dem_limit_meldet_auch_ein_gueltiges_konto_nicht_an` grün; `hit` vor `$next` ohne Unterscheidung |
| AK1 „Gegeben `= 30`, wenn von einer IP 31 Login-Versuche mit verschiedenen Kennungen in einer Minute kommen“ | bestanden | `test_ak1_der_31_…`: 30× 302 als Gegenprobe, Zeit eingefroren |
| AK1 „dann wird der 31. mit 429 abgewiesen“ | bestanden | derselbe Test; zusätzlich `test_ak4_mit_option_greift_das_limit_nach_neuaufbau_…` |
| AK2 „Gegeben die Option ist nicht gesetzt (`null`), wenn … mehr als 30 Versuche …, dann wird keiner mit 429 abgewiesen“ | bestanden | `test_ak2_ohne_option_…` grün |
| AK2 „(Verhalten wie bisher …)“ | bestanden | vorher nicht bestanden; jetzt keine Abhängigkeit von einer Limiter-Registrierung, alle 32 vorher roten Drossel-Tests grün (Suite) |
| AK2 „die Drosselung je Konto/Kennung aus `ThrottlesLogins` bleibt unverändert“ | bestanden | vorher teilweise; `DrosselschluesselTest`, `DrosselKontoMariaDbTest`, `DrosselschluesselMariaDbTest`, `DrosselschluesselFailoverTest`, `DrosselKontoTest` in der Suite grün; `test_ak2_drosselung_je_kennung_…` grün |
| AK3 „Gegeben die Option ist gesetzt, wenn eine andere IP Login-Versuche sendet, dann zählt sie getrennt“ | bestanden | `test_ak3_eine_andere_ip_zaehlt_getrennt` grün |
| AK4 „Gegeben die Option ist nicht gesetzt, dann trägt die Antwort von `POST /login` keine `X-RateLimit-*`-Header“ | bestanden | `test_ak4_ohne_option_traegt_…` grün (prüft `-Limit` und `-Remaining`, die beiden Header, die Laravel setzt) |
| AK4 „und `POST /login` funktioniert auch, nachdem die Instanz des RateLimiters im Container neu aufgebaut wurde (kein 500)“ | bestanden | `test_ak4_ohne_option_funktioniert_login_nach_neuaufbau_…` (`forgetInstance`, dann 302) grün; Gegenstück mit Option grün |
| Nicht-Ziel „Kein Limiter je IP für Passkey-, OIDC- oder Social-Login“ | bestanden | Diff ändert nur `POST login` |
| Nicht-Ziel „Keine Änderung an `ThrottlesLogins` und keine eigene Fehlerseite für 429“ | bestanden | weder `ThrottlesLogins` noch Views im Diff `main...HEAD` |
| Ziel „Standard aus ohne Verhaltensänderung für bestehende Apps“ | bestanden | vorher teilweise; bei Option aus ruft die Middleware nur `$next` – kein Cache-Zugriff, kein Header, keine Container-Abhängigkeit |

## Sicherheit
- Neue Middleware: keine Nutzereingabe außer `$request->ip()`, die nur gehasht in den Cache-Schlüssel geht; keine Ausgabe, kein Mass-Assignment, keine Mandantenfrage.
- Eigener Schlüsselpräfix `userauth-login-ip:` → kein gemeinsamer Zähler mit `ThrottlesLogins` oder den benannten Limitern (deren Schlüssel sind `md5(name.key)`).
- Kein 429-Versuch wird gezählt (`hit` erst nach der Prüfung) → Sperre verlängert sich nicht durch weitere Anfragen; entspricht Laravels `ThrottleRequests`.
- Reverse-Proxy/`TrustProxies`: README-Hinweis jetzt vorhanden (kann-Fund aus Prüfung 1 erledigt).

## Regressionen
- Ganze Suite `php artisan test --compact --testsuite=UserAuth` (`SUITE: ja`): **2678 grün** (25827 Assertions), Exit 0, 405 s. Darin die vier vorher roten Dateien und `LoginLimitJeIpTest` (12 Tests).
- Sonde `/tmp/claude-1000/s/068779634512/scratchpad/sonde/LoginLimitSondeTest.php` (nicht im Repo): `Retry-After: 60`, Fenster 59 s/61 s, `true` = aus.
- Pint `--test` auf die vier geänderten PHP-Dateien: bestanden.

## Funde: 0 muss, 1 sollte, 0 kann
- erledigt (muss aus Prüfung 1): 32 rote Drossel-Tests — Suite grün.
- erledigt (sollte aus Prüfung 1): Header-Test ohne Option — `test_ak4_ohne_option_traegt_…`.
- erledigt (kann aus Prüfung 1): README-Hinweis Reverse-Proxy/`TrustProxies`.
- sollte: Die Spec-Aussagen „Header `Retry-After`“ und „Zeitfenster 60 s“ haben keinen Test im Branch; nur per Sonde bestätigt (`Retry-After: 60`; nach 59 s noch 429, nach 61 s wieder 302). Ein Test mit `travel()` und `assertHeader('Retry-After')` in `LoginLimitJeIpTest` würde sie festhalten.

## Neue Tasks: keine
Dashboard-Werkzeuge (`task-search-tool`, Task anlegen) standen dem Reviewer in dieser Sitzung nicht zur Verfügung; der sollte-Fund ist klein und gehört in die Nacharbeit dieses Branches (sonst Folge-Task „userauth – Nacharbeit aus Review login-limit-ip-2765“, `priority: niedrig`, anlegen).

## Fazit: freigegeben
Volles Review statt reiner Nachprüfung, weil die Spec seit der ersten Prüfung geändert wurde und der Fix eine neue Middleware-Klasse bringt.
