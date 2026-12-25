# Vorprüfungen neben Sanctum (#5171)
Stand: umgesetzt, HTTP-Nachweis mit und ohne Cache ok, nächster Schritt Review

## Gehört in ein Paket für alle?
- Nutzende Apps: 20 (composer.lock und vendor), 19 davon mit Sanctum; nur app-nodedraw trägt die Prüfungen selbst ein.
- a) Alle Apps mit Sanctum brauchen es. b) Verhalten ändert sich nur, wo Passwortablauf oder 2FA eingeschaltet ist; das war dort immer so zugesagt (Fehlerbehebung). Lokale `.env`: überall aus oder nicht gesetzt. Standardwerte, Config, Migrationen unverändert. c) Die Schalter gibt es schon, Standard aus.
- Entscheidung: für alle bauen, Patch 5.1.1.

## Ursache
`MiddlewarePrioritaet::inRouterUndKernel` setzt am vor dem Boot erzeugten Kernel nur die Priorität, nicht die Gruppe `web`. Der nächste Kernel-Aufruf (Sanctum: `prependToMiddlewarePriority`) schreibt die Kernel-Gruppen auf den Router zurück, ohne die Prüfungen.

## Weg
Prüfungen immer auch in die Kernel-Gruppe eintragen; dabei die Router-Gruppen und Aliase vorher sichern und danach wiederherstellen (wie heute bei der Priorität), dann am Router eintragen (`pushMiddlewareToGroup` verhindert Doppelte). Der getrennte `afterResolving`-Block im Provider geht darin auf.

Bestehende Tests: tests/Feature/RechtePrioritaetTest.php, tests/Feature/PasswortAendernAktuellesPasswortTest.php, tests/Feature/PasswordLoginTwoFactorTest.php, tests/Feature/Nachbesserung/PostRoutenTest.php
- [x] T1 (AK1–AK5) [pro] Kernel-Gruppe – Tests: tests/Feature/Anmeldung/VorpruefungenNebenSanctumTest.php
- [x] T2 (AK6) [pro] Hinweis auf der Seite „Passwort ändern“ – Tests: tests/Feature/PasswortAbgelaufenHinweisTest.php
