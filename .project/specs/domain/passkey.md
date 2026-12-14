<!-- spec-status: ungeprueft -->
# Passkey

Eine WebAuthn-Anmeldeinformation eines Benutzers (Tabelle `user_passkeys`). Genutzt von [Anmeldung mit Passkey](../features/anmeldung/passkey-login.md) und [Passkey hinzufügen nur nach Bestätigung](../features/anmeldung/passkey-bestaetigung.md); Spaltentypen stehen in der Migration des Pakets.

## Felder
| Feld | Pflicht | Bedeutung und Regeln |
|---|---|---|
| `user_id` | ja | Besitzer; immer der angemeldete Benutzer beim Anlegen, nie eine Id aus der Anfrage |
| `name` | ja | Bezeichnung, z. B. „Handy“; höchstens 100 Zeichen, leer = „Passkey“ |
| `credential_id` | ja | Kennung der Anmeldeinformation (Hash oder Base64url), eindeutig |
| `credential_source` | ja | serialisierte Anmeldeinformation mit öffentlichem Schlüssel und Signaturzähler |
| `last_used_at` | nein | Zeitpunkt der letzten erfolgreichen Anmeldung bzw. Bestätigung |
| `created_at`, `updated_at` | ja | Zeitstempel |

## Beziehungen
- Gehört zu genau einem Benutzer (`users`); ein Benutzer hat beliebig viele Passkeys. Wird der Benutzer echt gelöscht, werden seine Passkeys mitgelöscht.

## Offene Punkte
