# Plan #3329 RegistrierungTest AK11 wackelt unter paratest (500)
Stand: T1–T3 fertig (T2: Regression 5472df3, Fix danach; paratest 8 Prozesse 2717 grün); abschliessen
Bestehende Tests: tests/Feature/ViteEintraegeTest.php, tests/Feature/Registrierung/RegistrierungTest.php

Befund: Testbench-Log `vendor/orchestra/testbench-core/laravel/storage/logs/laravel-2026-12-13.log` Zeile 21343 (12:21:30 UTC, Lauf #3323):
`Unable to locate file in Vite manifest: resources/css/app.css (View: src/Resources/views/partials/assets.blade.php)`, ausgelöst
in RegistrierungTest.php:666 (antwortMerkmale → get($ziel)). Ursache: `ViteEintraegeTest` schreibt und löscht `public_path('build/manifest.json')`
in der Testbench-`public/`, die alle paratest-Prozesse teilen. Ein paralleler Prozess liest das Manifest im Partial (Eintrag vorhanden → @vite),
`Vite` liest es danach erneut bzw. hält es statisch im Speicher → Eintrag fehlt → 500.

Gehört in ein Paket für alle? Nicht zutreffend: eigener Fund aus packages_dev, nur Testcode des Pakets, kein Verhalten für Apps.

- [x] T1 (Regression) [pro] ViteEintraegeTest schreibt das Manifest in einen eigenen public-Pfad je Test (usePublicPath auf Temp-Ordner), nie in die geteilte Testbench-public/ — Tests: tests/Feature/ViteEintraegeTest.php
- [x] T2 (Regression, Fund aus paratest-Lauf des Coders: VerwaltungNacharbeitTest:27 „userauth-verwaltung.css exists“ rot) [pro] VerwaltungCssTest Randfall 2 benennt die echte Paketdatei src/Resources/assets/css/userauth-verwaltung.css um → parallele Tests finden sie nicht. AuthAssetVersion bekommt optionales Konstruktor-Argument für das Asset-Verzeichnis (Standard unverändert), der Test bindet eine Instanz mit leerem Temp-Ordner statt umzubenennen — Tests: tests/Feature/VerwaltungCssTest.php, tests/Feature/VerwaltungNacharbeitTest.php
- [x] T3 CHANGELOG 4.9.2
