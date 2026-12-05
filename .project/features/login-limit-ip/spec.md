# Spec: Login – zusätzlicher Limiter je IP (Option, #2765)

## Ziel
`POST /login` lässt sich optional je IP drosseln. Bisher zählt nur `ThrottlesLogins` (Konto bzw. Kennung + IP); wechselnde Kennungen für **verschiedene** Konten (Credential Stuffing, Passwort-Spraying) bremst das nicht.

## Entscheidung (Joerg über torrent-admin, 2026-12-05)
Config-Option `userauth.login_limit_je_ip` (Env `USERAUTH_LOGIN_LIMIT_JE_IP`), Standard aus (`null`), Beispielwert 30 Anfragen je Minute; Minor-Version, README und Changelog.

## Lösung
Benannter Limiter `userauth-login-ip` auf `POST /login` (Middleware `throttle:userauth-login-ip`). Ist die Option eine ganze Zahl > 0, gilt `Limit::perMinute(<wert>)` je IP; sonst (`null`, leer, 0, ungültig) `Limit::none()` – die Route verhält sich wie bisher (keine Zählung, keine `X-RateLimit`-Header). Gezählt wird jede Anfrage an `POST /login` (auch erfolgreiche), wie bei den übrigen benannten Limitern des Pakets.

## Akzeptanzkriterien
- **AK1** Gegeben `userauth.login_limit_je_ip = 30`, wenn von einer IP 31 Login-Versuche mit verschiedenen Kennungen in einer Minute kommen, dann wird der 31. mit 429 abgewiesen.
- **AK2** Gegeben die Option ist nicht gesetzt (`null`), wenn von einer IP mehr als 30 Login-Versuche mit verschiedenen Kennungen in einer Minute kommen, dann wird keiner mit 429 abgewiesen (Verhalten wie bisher; die Drosselung je Konto/Kennung aus `ThrottlesLogins` bleibt unverändert).
- **AK3** Gegeben die Option ist gesetzt, wenn eine andere IP Login-Versuche sendet, dann zählt sie getrennt (der Zähler gilt je IP).

## Nicht-Ziele
- Kein Limiter je IP für Passkey-, OIDC- oder Social-Login (eigene Routen, teils schon `throttle:30,1`).
- Keine Änderung an `ThrottlesLogins` und keine eigene Fehlerseite für 429 (Laravel-Standard).

## Version
4.8.0 (Minor: neue Option, Standard ändert nichts).
