# Plan #3329 RegistrierungTest AK11 wackelt unter paratest (500)
Stand: Ursache gefunden, test-writer Regressions-Test
Bestehende Tests: tests/Feature/ViteEintraegeTest.php, tests/Feature/Registrierung/RegistrierungTest.php

Befund: Testbench-Log `vendor/orchestra/testbench-core/laravel/storage/logs/laravel-2026-12-13.log` Zeile 21343 (12:21:30 UTC, Lauf #3323):
`Unable to locate file in Vite manifest: resources/css/app.css (View: src/Resources/views/partials/assets.blade.php)`, ausgelöst
in RegistrierungTest.php:666 (antwortMerkmale → get($ziel)). Ursache: `ViteEintraegeTest` schreibt und löscht `public_path('build/manifest.json')`
in der Testbench-`public/`, die alle paratest-Prozesse teilen. Ein paralleler Prozess liest das Manifest im Partial (Eintrag vorhanden → @vite),
`Vite` liest es danach erneut bzw. hält es statisch im Speicher → Eintrag fehlt → 500.

Gehört in ein Paket für alle? Nicht zutreffend: eigener Fund aus packages_dev, nur Testcode des Pakets, kein Verhalten für Apps.

- [ ] T1 (Regression) [pro] ViteEintraegeTest schreibt das Manifest in einen eigenen public-Pfad je Test (usePublicPath auf Temp-Ordner), nie in die geteilte Testbench-public/ — Tests: tests/Feature/ViteEintraegeTest.php
- [ ] T2 CHANGELOG (Tests, kein Release-Inhalt)
