Stand: Review ohne muss, Hinweis zu alten Cache-Zeilen ergänzt (#5232), nächster Schritt Merge
Gehört in ein Paket für alle? Ja (20 Projekte, gleicher Fehler, keine Option nötig, Patch-Version).
Bestehende Tests: tests/Feature/DrosselschluesselTest.php, tests/Feature/DrosselschluesselFailoverTest.php, tests/Feature/Passkey/PasskeyVerwaltungTest.php
- [x] T1 #5220 (drossel-konto AK8, AK9) [pro] Schlüssel immer hashen, Präfix-Berechnung entfernen, max:255 — Tests: DrosselschluesselTest, DrosselschluesselFailoverTest
- [x] T2 #5221 (passkey-bestaetigung AK14) [pro] @csrf, method, action in beiden Themes — Tests: PasskeyVerwaltungTest
