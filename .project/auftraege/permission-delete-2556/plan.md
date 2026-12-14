# permission-delete-2556 (Task #2556, bugfix)

Fehlerbild: `PermissionController::delete($id)` löscht zuerst alle `Permission` mit `group_id = $id`, erst danach `PermissionGroup::findOrFail($id)`; beides ohne Transaktion. Fehlt die Gruppe oder scheitert ihr Löschen, sind die Rechte schon weg.

Gehört in ein Paket für alle? Nutzende Apps: IST-Zeiten, berichte, consentlaw, corlog-online.de, dashboard, db-anonymizer, deploy, dokumente, gallerie, homepage-betreuung.com, kunden, newLV, start.lan, upload, wp-updates. a) alle; b) nur der Fehlerfall ändert sich; c) entfällt. Entscheidung: allgemein bauen, Patch 4.9.3.

Zweiter Fund (POST users/passkeys/reset/{id} bei passkey.enabled=false): bewusst belassen (AK15/AK16 passkey-login: Admin darf Passkeys löschen, auch Aufräumen nach dem Abschalten), siehe Task-Protokoll.

## AK
- **AK1** Gegeben eine Rechtegruppe-ID ohne Gruppe in `permission_groups`, aber mit Rechten (`permissions.group_id` = ID), wenn `DELETE permission/delete/{id}` aufgerufen wird, dann antwortet die Anwendung mit 404 und alle Rechte mit dieser `group_id` sind noch vorhanden.
- **AK2** Gegeben eine Rechtegruppe mit Rechten, wenn das Löschen der Gruppe scheitert (Ausnahme beim `delete` der Gruppe), dann sind alle Rechte der Gruppe noch vorhanden (Rechte und Gruppe in einer Transaktion).
- **AK3** Gegeben eine Rechtegruppe mit Rechten, wenn sie gelöscht wird, dann sind Gruppe und Rechte gelöscht und es folgt die Weiterleitung auf `permission` mit Erfolgsmeldung (wie bisher).

Stand: T1 fertig (35 Tests grün), nächster Schritt abschliessen
Bestehende Tests: tests/Feature/NeuesRechtTest.php tests/Feature/LoeschDialogKitComponentTest.php
- [x] T1 (AK1, AK2, AK3) [pro] PermissionController::delete: findOrFail zuerst, DB::transaction — Tests: tests/Feature/PermissionGruppeLoeschenTest.php
