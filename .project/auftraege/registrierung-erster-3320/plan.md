# Plan #3320 Registrierung Modus „erster“
Spec: .project/features/registrierung-erster/spec.md (selbst freigegeben, automode 2026-12-13)
Stand: Spec geschrieben; nächster Schritt test-writer T1
Bestehende Tests: tests/Feature/Registrierung/RegistrierungTest.php, tests/Feature/Registrierung/BestaetigungTest.php, tests/Feature/UsersTableSeederTest.php

Gehört in ein Paket für alle? Nutzende Apps: IST-Zeiten, berichte, consentlaw, corlog-online.de, dashboard, db-anonymizer, deploy, dokumente, gallerie, homepage-betreuung.com, kunden, newLV, start.lan, upload, wp-updates (+ secure neu). a) für alle sinnvoll (frische Instanz ohne Server-Befehl), b) Standard bleibt aus, false/true wie bisher, c) Option mit sicherem Standard → allgemein bauen, 4.9.0.

- [ ] T1 (AK1–AK10) [senior] Modus erster (Auth/Rolle admin, Sperre gegen gleichzeitige Anlage) — Tests: tests/Feature/Registrierung/RegistrierungErsterTest.php, tests/Feature/Registrierung/RegistrierungErsterMariaDbTest.php (AK4), tests/Feature/UsersTableSeederTest.php (AK9)
- [ ] T2 README, CHANGELOG 4.9.0
