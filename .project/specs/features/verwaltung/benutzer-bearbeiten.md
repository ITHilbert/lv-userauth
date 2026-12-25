# Benutzer anlegen und bearbeiten: Profilfelder

## Zweck
Welche Felder das Formular zeigt, steuert `userauth.user.*`. Ausgeblendete Felder fehlen in der Anfrage; beim Bearbeiten darf dadurch nichts verloren gehen (#5195).

Profilfelder: `firstname`, `lastname`, `smallname`, `title`, `private_email`, `street`, `postcode`, `city`, `country`, `ustid`, `phone`, `phone2`, `mobile`, `fax`, `skype`, `comment`, `anrede_id`, `signature_rule_id`. `hourly_rate` und `birthday` verhalten sich gleich (README, „Stundensatz und Geburtstag“).

## Akzeptanzkriterien
- **AK1** Gegeben ein Benutzer mit gefüllten Profilfeldern (z. B. Land und USt-IdNr.), wenn das Formular ohne diese Felder gespeichert wird, dann behalten alle fehlenden Felder ihren Wert, auch `anrede_id` und `signature_rule_id`.
- **AK2** Gegeben ein Profilfeld wird leer mitgeschickt, wenn gespeichert wird, dann wird es geleert; `anrede_id` und `signature_rule_id` stehen dann auf dem Vorgabewert 1.
- **AK3** Gegeben ein neuer Benutzer, wenn Profilfelder in der Anfrage fehlen, dann gelten die Vorgabewerte: leer, `anrede_id` und `signature_rule_id` 1. Das gilt auch beim Wiederherstellen eines gelöschten Benutzers.
- **AK4** Gegeben der Anzeigename wird aus Vor- und Nachname gebildet (`userauth.name` 1 bis 4) oder manuell gepflegt (0), wenn beim Bearbeiten ein dafür nötiges Feld fehlt, dann zählt dessen gespeicherter Wert.
