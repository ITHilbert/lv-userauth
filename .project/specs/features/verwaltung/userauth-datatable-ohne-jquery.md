<!-- spec-status: ungeprueft -->
# Verwaltungslisten ohne jQuery

## Zweck
Die Verwaltungsseiten `/users`, `/roles`, `/permissions` und `permission.js` laufen ohne jQuery; der Host braucht nur `window.DataTable` (DataTables 2) (#1356, #2267).

## Regeln
- Hat der Host jQuery trotzdem geladen, funktionieren die Listen unverändert (`new DataTable` ohne jQuery-Wrapper).
- Mehrere neue Zeilen nach Validierungsfehler: `hoechsteNeueNummer` zählt weiter ab der höchsten vorhandenen Nummer.
- Die globalen Funktionen von `permission.js`, auf die `onclick`/`onchange` in den Views zeigen, bleiben bestehen.

## Akzeptanzkriterien
- **AK1** Gegeben die Seiten `user.index`, `role.index`, `permission.index`, wenn sie gerendert werden, dann enthält das Inline-Skript `new DataTable('.data-table', {…})` und keinen Aufruf von `$` oder `jQuery`. Optionen, Spalten (`data`/`name`, Aktionsspalte `orderable: false`, `searchable: false`), `processing`, `serverSide`, `responsive`, `language.url` (Ende `vendor/laravelkit/DataTable_DE.json`) und die Ajax-URL (`route('user'|'role'|'permission')`) bleiben wie bisher.
- **AK2** Gegeben ein Browser ohne jQuery (`window.$` und `window.jQuery` nicht definiert) mit `window.DataTable`, wenn `DOMContentLoaded` eintritt, dann wird `.data-table` genau einmal ohne Fehler initialisiert.
- **AK3** Gegeben die Ajax-Option der Listen, wenn DataTables ohne jQuery lädt, dann trägt die Anfrage den Header `X-Requested-With: XMLHttpRequest` (die Controller prüfen `$request->ajax()`). Die Option ist `ajax: { url: <route>, headers: { 'X-Requested-With': 'XMLHttpRequest' } }`.
- **AK4** Gegeben `permission.js`, wenn es geladen wird, dann ruft es weder `$` noch `jQuery` auf (Vanilla-JS). Verhalten gleich: Änderung von `group_display` setzt `group_name`; `showSinglePermissions`, `newPermission`, `deletePermission`, `editIntern` bleiben globale Funktionen mit derselben Wirkung auf das DOM (Zeile klonen, Nummern, ids/names, `d-none`, `delete_*`-Namen).
- **AK5** Gegeben die README, wenn sie gelesen wird, dann nennt sie keine jQuery-Pflicht mehr; Voraussetzung ist `window.DataTable` (DataTables 2, ohne jQuery), und die Listen rufen `new DataTable('.data-table', …)` auf. Der CHANGELOG hat einen Eintrag `3.4.0`.
- **AK6 (#2267)** Gegeben ein Host, der die Seiten-Skripte erst nach `DOMContentLoaded` einfügt (`document.readyState` ist beim Ausführen des Inline-Skripts `interactive` oder `complete`, das Ereignis ist schon gefeuert), wenn das Inline-Skript von `user.index`, `role.index` oder `permission.index` läuft, dann initialisiert es `.data-table` sofort genau einmal (kein Warten auf `DOMContentLoaded`); ist `readyState` `loading`, wartet es wie bisher auf `DOMContentLoaded` und initialisiert genau einmal.

## Offene Punkte
