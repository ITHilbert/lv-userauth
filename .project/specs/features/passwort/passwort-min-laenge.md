<!-- spec-status: ungeprueft -->
# Passwort-Mindestlänge

## Zweck
Die Mindestlänge neuer Passwörter ist über `userauth.passwort.min_laenge` einstellbar (Standard 8, #1593).

## Regeln
- Gilt überall, wo `NeuesPasswortRegeln` greift: Ändern, Zurücksetzen mit Token, Anlegen und Ändern durch den Admin, Selbstregistrierung.
- Der Wert wird in `NeuesPasswortRegeln::regeln()` je Aufruf gelesen.
- Ungültiger Wert (nicht ganzzahlig, < 1, leer): es gilt 8.
- Die Meldung nennt die tatsächliche Mindestlänge (Laravel-Standardmeldung `min`).

## Akzeptanzkriterien
- **AK1** Gegeben `userauth.passwort.min_laenge` = 12, wenn `POST /password/update` ein Passwort mit 11 Zeichen bekommt, dann Validierungsfehler im Feld `password` und der Hash bleibt unverändert; mit 12 Zeichen geht es durch.
- **AK2** Gegeben `userauth.passwort.min_laenge` = 12, wenn `POST /password/updatewithtoken` (Zurücksetzen mit gültigem Token) ein Passwort mit 11 Zeichen bekommt, dann Validierungsfehler im Feld `password`; mit 12 Zeichen geht es durch.
- **AK3** Gegeben kein Config-Wert (Schlüssel fehlt), wenn ein Passwort mit 7 Zeichen gesetzt wird, dann Validierungsfehler; 8 Zeichen gehen durch (Standard 8, bestehende Hosts unverändert).
- **AK4** Gegeben `userauth.passwort.min_laenge` = 12, wenn ein Admin ein Konto anlegt oder das Passwort ändert und die Selbstregistrierung ein Passwort mit 11 Zeichen bekommt, dann Validierungsfehler im Feld `password`.
- **AK5** Gegeben `src/Config/config.php` des Pakets, wenn sie gelesen wird, dann enthält sie `passwort.min_laenge` mit Standard 8 (Env `USERAUTH_PASSWORT_MIN_LAENGE`); README nennt die Einstellung, CHANGELOG hat einen Eintrag `3.5.0`.

## Offene Punkte
