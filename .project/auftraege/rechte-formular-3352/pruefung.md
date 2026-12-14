# Prüfung: rechte-formular-3352 — 2026-12-14
Branch `task/rechte-formular-3352` (936e8d3), Spec `.project/specs/features/verwaltung/rechte-formular-entwicklung.md`.

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| Lösung „nicht gesetzt bzw. `null` oder leer: an, wenn `APP_ENV` `local` oder `testing` ist, sonst aus“ | bestanden | `RechteFormularEinstellungen::aktiv()`; Tests ak2 (local/testing), ak1 (production), `test_ak2_ak1_leer_gesetzter_schalter_folgt_der_umgebung` grün |
| Lösung „`true`, `1`, `"1"`, `"true"`, `"on"`, `"yes"` (Groß-/Kleinschreibung und Leerzeichen egal): an“ | bestanden | DataProvider `schalterAn` inkl. `'  TRUE '`, `'Yes'` grün |
| Lösung „jeder andere Wert (`false`, `"0"`, `"off"`, unbekannter Text): aus“ | bestanden | DataProvider `schalterAus` (false, 0, '0', 'false', 'off', 'no', 'vielleicht') grün |
| Lösung „Routen … bleiben registriert“ | bestanden | `test_ak6_…` (Route::has je Name); Sonde: `gatherMiddleware()` zeigt Routen mit `EnsureRechteFormularEnabled` |
| Lösung „antworten bei ‚aus‘ aber vor allen anderen Prüfungen mit 404“ | bestanden | Sonde (Scratchpad, production, CSRF aktiv): POST store ohne Token als Admin 404, als Gast 404, DELETE ohne Token als Gast 404 (kein 419/302); Middleware-Priorität: Schalter nach StartSession, vor ShareErrors/Auth/hasRole; im Test selbst nur mit gültigem Token geprüft (siehe sollte) |
| Lösung „(Middleware, Prüfung zur Request-Zeit, auch mit Routen-Cache)“ | teilweise | Prüfung liest Config und Umgebung in `handle()`; Test `test_randfall_umschalten_wirkt_zur_request_zeit_angenaehert` schaltet im selben Lauf um; echter `route:cache` nicht gebaut |
| Lösung „Route `no-permission` ist nicht betroffen“ | bestanden | `test_ak8_no_permission_antwortet_wie_bisher_bei_formular_aus` grün; Route liegt außerhalb der Gruppe (web.php:124) |
| Lösung „Blade-Bedingung `@userauthRechteFormular … @enduserauthRechteFormular` (mit `@else`)“ | bestanden | `Blade::if('userauthRechteFormular', …)`; `test_ak7_…` 5 Fälle grün |
| Lösung „Artisan-Befehl … (`CreatePermissionCommand`) bleibt in allen Umgebungen“ | bestanden | Befehl nicht geändert (Diff), `NeuesRechtTest` grün |
| Lösung „README (Abschnitt Konfiguration und Upgrade auf 5.0) und CHANGELOG mit Upgrade-Hinweis: Menüpunkt in die Bedingung legen“ | bestanden | README: .env-Beispiel, Abschnitt „Rechte-Seiten nur in der Entwicklung“, „Upgrade auf 5.0“ Punkt 1; CHANGELOG 5.0.0 „Upgrade“ |
| Lösung „wer die Seite in Produktion braucht, setzt `USERAUTH_RECHTE_FORMULAR=true`“ | bestanden | README Upgrade Punkt 2, CHANGELOG |
| AK1 „production, Schalter nicht gesetzt … eine der Routen permission, .create, .store, .edit, .update, .delete … dann 404“ | bestanden | `test_ak1_…` mit DataProvider über alle 6 Routen grün |
| AK1 „und es wird nichts angelegt, geändert oder gelöscht“ | bestanden | Vergleich `permissions`, `permissions_groups`, `role_permission` vorher/nachher je Route |
| AK2 „local (oder testing), Schalter nicht gesetzt … Rechte-Seite wie bisher angezeigt“ | bestanden | `test_ak2_entwicklung_ohne_schalter_zeigt_die_rechte_seite` (local, testing) grün |
| AK2 „und Anlegen, Bearbeiten und Löschen funktionieren wie bisher“ | bestanden | `test_ak2_…anlegen_bearbeiten_loeschen_wie_bisher` prüft DB-Wirkung; Altbestand `RechteGruppeTest`, `PermissionGruppeLoeschenTest`, `NeuesRechtTest` grün |
| AK3 „production und `USERAUTH_RECHTE_FORMULAR=true` … Seite angezeigt“ | bestanden | `test_ak3_…` grün (Config-Wert gesetzt, nicht echte .env – gleichwertig, da `env()` nur in config.php) |
| AK4 „local und `USERAUTH_RECHTE_FORMULAR=false` … 404“ | bestanden | `test_ak4_…` grün |
| AK5 „Formular aus, Gast `GET permissions` … 404“ | bestanden | `test_ak5_…` mit Gegenprobe (an → Redirect) grün |
| AK5 „(keine Weiterleitung zum Login, die die Seite verriete)“ | bestanden | Test prüft fehlenden `Location`-Header |
| AK6 „Formular aus, View erzeugt `route('permission')` … keine Ausnahme“ | bestanden | `test_ak6_…` rendert Blade mit `route('permission')` in production |
| AK7 „wenn das Formular an ist, dann erscheint A“ | bestanden | Fälle local/testing ohne Schalter, production mit `true` |
| AK7 „sonst B“ | bestanden | Fälle production ohne Schalter, local mit `false` |
| AK8 „Formular aus … Rolle bearbeitet, dann sieht er weiter die Rechte zum Zuordnen“ | bestanden | `test_ak8_rolle_bearbeiten…` prüft `name="permission[id]"` je Recht |
| AK8 „und kann sie speichern“ | bestanden | gleicher Test, `role_permission` danach genau [id0, id2] |
| AK8 „`no-permission` antwortet wie bisher“ | bestanden | `test_ak8_no_permission…` grün |
| Randfall „`APP_ENV=staging` gilt als ausgeliefert → aus, außer der Schalter ist an“ | bestanden | `test_randfall_staging_ist_aus_ausser_schalter_an` grün |
| Randfall „Routen-Cache: Umschalten wirkt ohne neuen Cache“ | teilweise | wie oben, angenähert ohne echten `route:cache` |
| Randfall „Config-Cache muss … neu gebaut werden“ | bestanden | README Upgrade Punkt 2 nennt `config:cache` |
| Nicht-Ziel „Kein Ausblenden der Menüpunkte in den Apps“ | bestanden | Diff berührt nur das Paket |
| Nicht-Ziel „Keine Änderung an Rollen- und Benutzerverwaltung“ | bestanden | RoleController/UserController/Views unverändert; Rollen-Routen ohne neue Middleware |
| Version „5.0.0 (Major …)“ | bestanden | CHANGELOG `## 5.0.0`, Commit `feat(userauth)!` |

## Sicherheit
- Autorisierung/Grenze: 404 greift vor `auth`, `hasRole:admin`, CSRF (Sonde mit echtem POST/DELETE ohne Token, Gast und Admin) – keine Umgehung über Methode oder fehlende Anmeldung. Nicht-Admin bekommt 404 statt 403 (`test_ak1_nutzer_ohne_adminrolle…`).
- Host-Config `permissions_middleware` wird nur erweitert (`[EnsureRechteFormularEnabled, ...(array) config]`), die eigene Middleware lässt sich über die Config nicht entfernen.
- Schalter liest nur Config, kein Request-Eingang; keine neue Validierung oder Mass-Assignment-Fläche.
- Paket-eigene Views verlinken die Rechte-Seiten nur innerhalb der Rechte-Seiten selbst (kein Menü im Paket).

## Regressionen
- `tests/Feature/RechteFormularEntwicklungTest.php`: OK (37 Tests, 74 Assertions)
- Plan „Bestehende Tests“: `NeuesRechtTest` OK (16), `PermissionGruppeLoeschenTest` OK (3), `RechteGruppeTest` OK (17), `RolePermissionTest` OK (7)
- Testdateien, die die geänderten Dateien/Permission-Routen nennen: AdminPasswort, AdminRolleAendern, AdminViewsKit (191), AdminViewsSkripte (106), Anmeldung/AnmeldungPerBenutzerverwaltung, Benutzerbild, CrudGruppeUmbenennenGeloeschte, DatatablesOptik, DeleteAnzeige, EnglischeErfolgsmeldungen, Erstpasswort, GeloeschteEmail, Haertung/* (6 Dateien), KleineFehler, LoeschDialog*, Nachbesserung/* (4), NurAdmin, NurAdminRollenschutz, Passkey/* (3), Passwort* (4), RechtEindeutig*, RechtSeitentitel, RechtePrioritaet (83), RechtegruppeNamen, RechtegruppenFilter, RechtenamenRegel, RolleLaenge, RolleValidierung, Seeder*, VerborgeneRechte, VerwaltungKernMarkup, VerwaltungNacharbeit, Zugriff403 – alle OK.
- Pint `--test` auf den geänderten PHP-Dateien: passed.
- Ganze Suite nicht gelaufen (kein `SUITE: ja`).

## Funde: 0 muss, 1 sollte, 1 kann
- sollte: Aussage „vor allen anderen Prüfungen“ (README: „vor … CSRF“) hat keinen Test ohne CSRF-Token; alle POST/DELETE im Test senden ein gültiges Token. Verhalten per Sonde bestätigt (404 statt 419). → #3358
- kann: Randfall Routen-Cache nur angenähert (Umschalten im selben Lauf statt echtem `route:cache`); Code liest zur Request-Zeit, Risiko gering. In #3358 als optional genannt.

## Neue Tasks: #3358 Rechte-Formular – Nacharbeit aus Review rechte-formular-3352

## Fazit: freigegeben
