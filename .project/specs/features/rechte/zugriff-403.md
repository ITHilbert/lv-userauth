<!-- spec-status: ungeprueft -->
# Antwort bei fehlendem Recht

## Zweck
`hasRole`, `isAdmin`, `hasPermission`, `hasPermissionAnd`, `hasPermissionOr` antworten bei fehlendem Recht nach `userauth.redirect_on_no_permission`; mit dem Wert `'403'` bekommen angemeldete Benutzer und Clients Status 403 statt einer Umleitung (#2183).

## Regeln
- Werte von `redirect_on_no_permission`: `login` (Standard, Umleitung auf /login), `no-permission` (Umleitung auf die Seite `no-permission`, Status 200), `'403'`.
- Fehlende Rechte liefern nie den Inhalt der Route.
- Umsetzung an einer Stelle für alle fünf Middlewares (`ZugriffVerweigert::fehlendesRecht()`); Fehlerseite Laravel-Standard `abort(403)` mit Text `userauth::permission.no-permission`.
- Eine POST-Anfrage ohne Recht mit `'403'` ergibt ebenfalls 403.

## Akzeptanzkriterien
- **AK1** Gegeben `userauth.redirect_on_no_permission = '403'` und ein angemeldeter Benutzer ohne das Recht, wenn er eine Route mit `hasRole`, `isAdmin`, `hasPermission`, `hasPermissionAnd` bzw. `hasPermissionOr` aufruft, dann antwortet die Anwendung mit Status 403 (keine Umleitung) und der Inhalt der Route erscheint nicht.
- **AK2** Gegeben dieselbe Einstellung `'403'`, wenn ein JSON-Client (`Accept: application/json`) abgelehnt wird, dann ist die Antwort Status 403 mit JSON-Body.
- **AK3** Gegeben die Einstellung `'403'`, wenn ein Gast (nicht angemeldet) eine solche Route aufruft, dann wird er wie bisher zur Anmeldung umgeleitet.
- **AK4** Gegeben die Einstellung `'403'` und ein Benutzer mit dem Recht, wenn er die Route aufruft, dann erreicht er den Inhalt (Status 200).
- **AK5** Gegeben der Standard (`login`) bzw. `no-permission`, wenn ein angemeldeter Benutzer ohne Recht abgelehnt wird, dann bleibt das Verhalten unverändert (Umleitung auf `login` bzw. `no-permission`).
- **AK6** Gegeben `config/config.php` und README, dann nennt der Kommentar zu `redirect_on_no_permission` den Wert `'403'`, und die README erklärt ihn im Abschnitt zu den Middlewares bzw. Rechten.

## Offene Punkte
- Das Grundverhalten (Umleitung bei `login` und `no-permission`, AK5) stammt aus der Spec „kleine-fehler“ (AK3/AK4, `tests/Feature/KleineFehlerTest.php`), die im Paket nicht als Spec vorliegt.
