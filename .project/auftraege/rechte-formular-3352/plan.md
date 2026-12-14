# rechte-formular-3352 (Task #3352, feature)

Spec: `.project/specs/features/verwaltung/rechte-formular-entwicklung.md` (AK1–AK8)

Gehört in ein Paket für alle? Nutzende Apps: IST-Zeiten, berichte, consentlaw, corlog-online.de, dashboard, db-anonymizer, deploy, dokumente, gallerie, homepage-betreuung.com, kunden, newLV, start.lan, upload, wp-updates. a) alle (Auftrag Joerg allgemein); b) ja, Rechte-Seiten in Produktion 404; c) Schalter `USERAUTH_RECHTE_FORMULAR`, Standard local/testing. Entscheidung: allgemein bauen, Major 5.0.0.

Stand: T1 fertig (Datei 37 grün), nächster Schritt abschliessen
Bestehende Tests: tests/Feature/NeuesRechtTest.php tests/Feature/PermissionGruppeLoeschenTest.php tests/Feature/RechteGruppeTest.php tests/Feature/RolePermissionTest.php
- [x] T1 (AK1–AK8) [pro] Config `rechte_formular`, Einstellungs-Klasse, Middleware vor der Permissions-Gruppe, Blade-Bedingung, README, CHANGELOG — Tests: tests/Feature/RechteFormularEntwicklungTest.php
