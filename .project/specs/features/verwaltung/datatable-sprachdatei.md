<!-- spec-status: ungeprueft -->
# DataTable-Sprachdatei

## Zweck
Die Listen /users, /roles, /permissions laden `vendor/laravelkit/DataTable_DE.json`. Die Datei kommt aus laravel-kit (ab 1.6.1, Publish-Tag `laravelkit-assets`, #1344); userauth bringt keine eigene Kopie und keine eigene Route mit (#661).

## Akzeptanzkriterien
- **AK1** Gegeben `composer.json` des Pakets, wenn die Anforderung an `ithilbert/laravel-kit` gelesen wird, dann erlaubt sie keine Version unter 1.6.1 (`^1.6.1`).
- **AK2** Gegeben die README, wenn nach `DataTable_DE.json` gesucht wird, dann steht dort der Befehl `php artisan vendor:publish --tag=laravelkit-assets`, und der Satz „kommt aus“ ohne Befehl ist weg.
- **AK3** Gegeben CHANGELOG.md, wenn gelesen, dann hat die oberste Version `3.5.3` einen Eintrag mit `#661`.

## Offene Punkte
- AK3 („oberste Version `3.5.3`“) galt nur zum Zeitpunkt von #661; der CHANGELOG steht heute bei 5.0.0. AK1 nennt `^1.6.1`; `composer.json` verlangt heute `^1.14` (erfüllt „keine Version unter 1.6.1“, aber nicht den Wortlaut in Klammern).
