# Passwort ändern – Darstellung

## Zweck
Die Seite „Passwort ändern“ (`password/edit.blade.php`) bleibt im hellen und im dunklen Modus der Anwendung lesbar (#5308, Fund aus NodeDraw #5229).

## Regeln
- Die Karte ist in beiden Modi weiß. Die Felder setzen Rahmen, Feldgrund und Schriftfarbe selbst und erben nichts vom Layout der Anwendung.
- Ein Feld mit Fehler hat statt des grauen einen roten Rahmen, nie beide Rahmenfarben zugleich.

## Akzeptanzkriterien
- **AK1** Gegeben die Seite im hellen oder dunklen Modus, wenn sie angezeigt wird, dann hat jedes Passwortfeld einen Rahmen mit mindestens 3:1 zum Grund, und Schrift, Platzhalter und Beschriftung haben mindestens 4,5:1.
- **AK2** Gegeben eine Fehlermeldung an einem Feld, dann gelten für Rahmen, Schrift und Meldung dieselben Werte.
- **AK3** Gegeben ein Passwortfeld (auch mit Fehler), wenn es den Tastaturfokus hat, dann zeigt es einen Fokusring mit mindestens 3:1 zum Grund.
