# Prüfung: vorpruefungen-sanctum — 2026-12-25

Branch `task/vorpruefungen-sanctum` (5e62440) gegen `main`.

**Sonde:** eigene kleine Anwendung (`Application::configure`, `public/index.php`, PHP-Server, SQLite, `SESSION_DRIVER=file`) mit userauth und echtem Sanctum 4.3.3, Aufrufe per curl. Zehn Läufe; Gegenprobe mit `src/` von `main`. „Cache“ heißt `config:cache` und `route:cache` mit echten Dateien; die Anwendung meldete beide als aktiv.

**V** = `tests/Feature/Anmeldung/VorpruefungenNebenSanctumTest.php` (18 grün, keiner übersprungen), **H** = `tests/Feature/PasswortAbgelaufenHinweisTest.php` (2 grün).

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| AK1 „enthält die Gruppe `web` des Routers beide Prüfungen je genau einmal“ (Kernel vor den Paketen) | bestanden | Sonde: Router [1,1], Kernel [1,1]; mit `src/` von `main` [0,0]; V |
| AK1 „gleich ob Sanctum vor oder nach userauth lädt“ | bestanden | Sonde in beiden Reihenfolgen, je mit und ohne Cache; V |
| AK1 „dasselbe gilt, wenn der Kernel nach den Paketen entsteht“ | bestanden | V, mit Stellvertreter und echtem Sanctum |
| AK2 „wird sie auf `password.edit` umgeleitet“ | bestanden | Sonde: `/seite` → 302 `/password/edit`; mit `src/` von `main` 200 |
| AK2 „auch mit Routen- und Config-Cache“ | bestanden | Sonde mit Cache: 302, in beiden Reihenfolgen. Dauerhafter Test nur angenähert, siehe Funde |
| AK2 „ist der Ablauf aus, bekommt sie die Seite“ | bestanden | Sonde: 200; V |
| AK3 „dann wird die Sitzung abgemeldet“ | bestanden | Sonde: `/seite` → 302 `/login`, nächster Aufruf wieder 302 `/login`; mit `src/` von `main` 200; V |
| AK4 „diese Einträge danach noch am Router vorhanden“ (Middleware, Alias, eigene Gruppe) | bestanden | V prüft alle drei und die Priorität |
| AK5 „steht jede Prüfung genau einmal in der Gruppe `web`“ | bestanden | Sonde: `withMiddleware(web: append)` mit echtem Sanctum davor und danach, [1,1]; V mit Stellvertreter |
| AK6 „genau einmal … mit einer `include.message`, die `warning` nicht ausgibt“ | bestanden | H; Sonde |
| AK6 „ebenso wie mit einer, die es tut“ | bestanden | H; Sonde mit der Meldungs-View von `deploy`, die das Layout ein zweites Mal einbindet: 1 Hinweis |
| AK6 „ohne `warning` in der Sitzung erscheint kein Hinweis“ | bestanden | H; Sonde: zweiter Aufruf 0 Hinweise |
| Regel „in die Gruppe `web` von Router **und** HTTP-Kernel“ | bestanden | Sonde und V zählen beide |
| Regel „bleiben Gruppen, Aliase und Priorität erhalten“ | bestanden | V (AK4); `RechtePrioritaetTest` 83 grün |
| Regel „Hat der Kernel keine Gruppe `web`, wird dort nichts eingetragen und kein Fehler geworfen“ | bestanden | V |
| Regel „legt den Hinweis als `warning` in die Sitzung“ | bestanden | H |

Nicht-Ziele nennt die Spec nicht. Neue Oberfläche, Rechtegruppe oder Upload gibt es nicht.

## Sicherheit
- Der Hinweis wird mit `{{ }}` ausgegeben. `{!! !!}` steht nur um die fertig gerenderte `include.message`.
- Die Prüfungen greifen jetzt, wo sie neben Sanctum bisher fehlten. In den lokalen `.env` unter `/home/joerg/projekte` ist keiner der beiden Schalter eingeschaltet; Live-Stände nicht geprüft.

## Regressionen
28 Testdateien einzeln gelaufen, 27 im ersten Lauf grün: V, H, die vier aus `plan.md` (`RechtePrioritaetTest`, `PasswortAendernAktuellesPasswortTest`, `PasswordLoginTwoFactorTest`, `PostRoutenTest`) und weitere, die die geänderten Klassen, die Priorität oder `password.edit` nennen, dazu `PasswortFehlerEinmalTest` und `VerwaltungCssTest`.

`PasswortHaeufigeTest` war einmal rot: AK7 brauchte 2,13 s statt unter 1,0 s, neben 24 gleichzeitigen Testprozessen. Der zweite Lauf allein war grün (16). Der Branch ändert daran nichts → #5174.

Pint grün. Keine Einträge in den Laravel-Logs der Sonde. Die ganze Suite lief hier nicht.

## Funde: 0 muss, 1 sollte, 1 kann
- sollte: AK2 mit Cache hat keinen dauerhaften Test mit echten Cache-Dateien; der Routen-Cache ist mit `setCompiledRoutes` nachgestellt, der Config-Cache fehlt (im Testkommentar offen benannt) — `VorpruefungenNebenSanctumTest.php`, #5173
- kann: „angenaehert“ in Kommentar und Testname von AK2, im Kommentar besser mit Umlaut.

Außerhalb der Spec: `homepage-betreuung.com` ersetzt die Seite „Passwort ändern“ durch eine eigene View, die `warning` nicht ausgibt. Dort fehlt der Hinweis, sobald der Ablauf eingeschaltet wird (aus dem Quelltext gelesen) → #5175.

## Neue Tasks
- #5173 Anmeldung/Vorprüfungen – Nacharbeit aus Review vorpruefungen-sanctum
- #5174 Tests/PasswortHaeufigeTest – Zeitgrenze in AK7 schwankt mit der Rechnerlast
- #5175 Kundenkonto/Passwort ändern – Hinweis auf abgelaufenes Passwort anzeigen (homepage-betreuung.com)

## Fazit: freigegeben
