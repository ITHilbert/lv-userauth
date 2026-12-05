# Prüfung: login-limit-ip-2765 — 2026-12-05

Branch `task/login-limit-ip-2765` (userauth), Commits `a7b68d8` (Spec), `b04b490` (Umsetzung 4.8.0). Spec `.project/features/login-limit-ip/spec.md`.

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
