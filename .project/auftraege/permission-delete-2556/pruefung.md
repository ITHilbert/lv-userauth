# Prüfung: permission-delete-2556 — 2026-12-14
| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| AK1 „Gegeben eine Rechtegruppe-ID ohne Gruppe …, wenn `DELETE permission/delete/{id}` aufgerufen wird, dann antwortet die Anwendung mit 404“ | bestanden | `test_ak1_fehlende_gruppe_ergibt_404_und_rechte_bleiben` grün; `findOrFail($id)` steht jetzt vor jeder Löschung (`PermissionController::delete`) |
| AK1 „und alle Rechte mit dieser `group_id` sind noch vorhanden“ | bestanden | derselbe Test: 2 Waisen-Rechte vor und nach dem Aufruf aktiv (`deleted_at` null); mit dem alten Code wären sie vor dem 404 soft-gelöscht worden (Test prüft das Kriterium wirklich) |
| AK2 „wenn das Löschen der Gruppe scheitert (Ausnahme beim `delete` der Gruppe), dann sind alle Rechte der Gruppe noch vorhanden“ | bestanden | `test_ak2_…` grün: `deleting`-Listener wirft, Gegenprobe `$ausgeloest`, 500, 4 Rechte und Gruppe weiter aktiv |
| AK2 „(Rechte und Gruppe in einer Transaktion)“ | bestanden | Code: Rechte-Löschschleife und `$group->delete()` in `DB::transaction`; Rollback durch AK2-Test belegt (Savepoint innerhalb RefreshDatabase) |
| AK3 „wenn sie gelöscht wird, dann sind Gruppe und Rechte gelöscht“ | bestanden | `test_ak3_…` grün: Gruppe nicht mehr aktiv, 0 aktive Rechte |
| AK3 „und es folgt die Weiterleitung auf `permission` mit Erfolgsmeldung (wie bisher)“ | bestanden | derselbe Test: `assertRedirect(route('permission'))`, Session `message` = `MsgDeleteSuccess`, `alert-type` = `success`; Rückgabe im Diff unverändert |
| ZIEL „kein Recht verloren, wenn die Gruppe fehlt oder ihr Löschen scheitert“ | bestanden | beide Fehlerpfade durch AK1/AK2 abgedeckt; Rechte werden nur noch über `$group->id` einer existierenden Gruppe gesucht |

## Sicherheit
- Route `permission.delete` unverändert unter `permissions_middleware` (`auth`, `hasRole:admin`, `TwoFactorMiddleware`); der Fix ändert keine Rechtegrenze. Kein Mass-Assignment, keine neue Eingabe, kein Raw-SQL.
- Kein neues Escaping-Thema (keine View geändert).

## Regressionen
- `php artisan test --compact packages/userauth/tests/Feature/PermissionGruppeLoeschenTest.php packages/userauth/tests/Feature/NeuesRechtTest.php packages/userauth/tests/Feature/LoeschDialogKitComponentTest.php` → 35 passed (181 assertions).
- `vendor/bin/pint --test` auf Controller und neuen Test → passed.
- Ganze Suite nicht verlangt (kein `SUITE: ja`).

## Funde: 0 muss, 0 sollte, 1 kann
- kann: AK1 im Plan nennt die Tabelle `permission_groups`, tatsächlich heißt sie `permissions_groups` (`src/Entities/PermissionGroup.php:17`); der Test nutzt den richtigen Namen.

## Neue Tasks: keine

## Fazit: freigegeben
