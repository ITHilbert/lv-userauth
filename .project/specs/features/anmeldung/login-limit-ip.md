<!-- spec-status: ungeprueft -->
# Login-Limiter je IP

## Zweck
`POST /login` lässt sich optional je IP drosseln. `ThrottlesLogins` zählt nur je Konto bzw. Kennung und IP ([Login-Drosselung je Konto](drossel-konto.md)); wechselnde Kennungen für verschiedene Konten (Credential Stuffing, Passwort-Spraying) bremst das nicht (#2765).

## Regeln
- Config `userauth.login_limit_je_ip` (Env `USERAUTH_LOGIN_LIMIT_JE_IP`), Standard aus (`null`), Beispielwert 30 Anfragen je Minute (Joerg über torrent-admin, 2026-12-05).
- Middleware des Pakets auf `POST /login` (`LoginLimitJeIp`), liest die Option zur Anfragezeit: Ist sie eine ganze Zahl > 0, zählt sie je IP mit dem Cache-RateLimiter (Schlüssel mit Präfix `userauth-login-ip:`, Zeitfenster 60 s) und antwortet ab Überschreitung mit 429 (`ThrottleRequestsException`, Header `Retry-After`); sonst (`null`, leer, 0, ungültig) reicht sie die Anfrage unverändert weiter – keine Zählung, keine `X-RateLimit`-Header.
- Gezählt wird jede Anfrage an `POST /login` (auch erfolgreiche), wie bei den übrigen Limitern des Pakets.
- Kein benannter Limiter (`throttle:<name>`): Die Route hinge sonst an der Registrierung im RateLimiter-Singleton; wird es neu aufgebaut (z. B. `forgetInstance` in Tests), antwortete `POST /login` mit 500 – auch bei ausgeschalteter Option.
- Passkey-, OIDC- und Social-Login haben eigene Routen mit eigener Drosselung (teils `throttle:30,1`); 429 nutzt die Laravel-Standardseite.

## Akzeptanzkriterien
- **AK1** Gegeben `userauth.login_limit_je_ip = 30`, wenn von einer IP 31 Login-Versuche mit verschiedenen Kennungen in einer Minute kommen, dann wird der 31. mit 429 abgewiesen.
- **AK2** Gegeben die Option ist nicht gesetzt (`null`), wenn von einer IP mehr als 30 Login-Versuche mit verschiedenen Kennungen in einer Minute kommen, dann wird keiner mit 429 abgewiesen (Verhalten wie bisher; die Drosselung je Konto/Kennung aus `ThrottlesLogins` bleibt unverändert).
- **AK3** Gegeben die Option ist gesetzt, wenn eine andere IP Login-Versuche sendet, dann zählt sie getrennt (der Zähler gilt je IP).
- **AK4** Gegeben die Option ist nicht gesetzt, dann trägt die Antwort von `POST /login` keine `X-RateLimit-*`-Header, und `POST /login` funktioniert auch, nachdem die Instanz des RateLimiters im Container neu aufgebaut wurde (kein 500).

## Offene Punkte
