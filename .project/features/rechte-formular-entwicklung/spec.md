# Spec: Rechte-Formular nur in der Entwicklung (#3352)

## Ziel
Rechte (Rechtegruppen mit ihren Rechten) legt nur der Entwickler an. In der ausgelieferten Version (Produktion) sind die Seiten zum Anlegen, Bearbeiten und Löschen von Rechten nicht erreichbar und nicht verlinkt. Die Zuordnung von Rechten zu Rollen und von Rollen zu Benutzern bleibt.

## Entscheidung (Joerg, Telegram 2026-12-14, Task #3352)
- Anzeige und Zugriff nur in der Entwicklung, serverseitig abgesichert, nicht nur Menüpunkt ausblenden.

## Lösung
- Config `userauth.rechte_formular` (`USERAUTH_RECHTE_FORMULAR`):
  - nicht gesetzt bzw. `null` oder leer: an, wenn `APP_ENV` `local` oder `testing` ist, sonst aus.
  - `true`, `1`, `"1"`, `"true"`, `"on"`, `"yes"` (Groß-/Kleinschreibung und Leerzeichen egal): an.
  - jeder andere Wert (`false`, `"0"`, `"off"`, unbekannter Text): aus.
- Die Routen `permission`, `permission.create`, `permission.store`, `permission.edit`, `permission.update`, `permission.delete` bleiben registriert (Apps rufen `route('permission')` im Layout auf), antworten bei „aus“ aber vor allen anderen Prüfungen mit 404 (Middleware, Prüfung zur Request-Zeit, auch mit Routen-Cache).
- Route `no-permission` ist nicht betroffen.
- Blade-Bedingung `@userauthRechteFormular … @enduserauthRechteFormular` (mit `@else`) für den Menüpunkt in den Apps.
- Artisan-Befehl zum Anlegen eines Rechts (`CreatePermissionCommand`) bleibt in allen Umgebungen.
- README (Abschnitt Konfiguration und Upgrade auf 5.0) und CHANGELOG mit Upgrade-Hinweis: Menüpunkt in die Bedingung legen; wer die Seite in Produktion braucht, setzt `USERAUTH_RECHTE_FORMULAR=true`.

## Akzeptanzkriterien
- **AK1** Gegeben `APP_ENV=production` und `USERAUTH_RECHTE_FORMULAR` nicht gesetzt, wenn ein angemeldeter Administrator eine der Routen `permission`, `permission.create`, `permission.store`, `permission.edit`, `permission.update`, `permission.delete` aufruft, dann antwortet die Anwendung mit 404 und es wird nichts angelegt, geändert oder gelöscht.
- **AK2** Gegeben `APP_ENV=local` (oder `testing`) und der Schalter ist nicht gesetzt, wenn ein Administrator `GET permissions` aufruft, dann wird die Rechte-Seite wie bisher angezeigt, und Anlegen, Bearbeiten und Löschen funktionieren wie bisher.
- **AK3** Gegeben `APP_ENV=production` und `USERAUTH_RECHTE_FORMULAR=true`, wenn ein Administrator `GET permissions` aufruft, dann wird die Seite angezeigt.
- **AK4** Gegeben `APP_ENV=local` und `USERAUTH_RECHTE_FORMULAR=false`, wenn ein Administrator `GET permissions` aufruft, dann antwortet die Anwendung mit 404.
- **AK5** Gegeben das Formular ist aus, wenn ein Gast `GET permissions` aufruft, dann antwortet die Anwendung mit 404 (keine Weiterleitung zum Login, die die Seite verriete).
- **AK6** Gegeben das Formular ist aus, wenn eine View `route('permission')` erzeugt, dann entsteht keine Ausnahme (Routen bleiben registriert).
- **AK7** Gegeben eine View mit `@userauthRechteFormular A @else B @enduserauthRechteFormular`, wenn das Formular an ist, dann erscheint A, sonst B.
- **AK8** Gegeben das Formular ist aus, wenn ein Administrator eine Rolle bearbeitet, dann sieht er weiter die Rechte zum Zuordnen und kann sie speichern; `no-permission` antwortet wie bisher.

## Randfälle
- Staging-Umgebung (`APP_ENV=staging`) gilt als ausgeliefert → aus, außer der Schalter ist an.
- Routen-Cache (`route:cache`): Umschalten wirkt ohne neuen Cache (Prüfung zur Request-Zeit); Config-Cache muss wie bei jeder Config neu gebaut werden.

## Nicht-Ziele
- Kein Ausblenden der Menüpunkte in den Apps (liegen in den Apps; Upgrade-Hinweis).
- Keine Änderung an Rollen- und Benutzerverwaltung.

## Version
5.0.0 (Major: Standard ändert das Verhalten in Produktion).
