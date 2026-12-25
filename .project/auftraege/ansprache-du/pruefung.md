# Prüfung: ansprache-du — 2026-12-25
Stand: `2736574` gegen `main`. „Vergleichslauf“ = alle Anmelde- und Verwaltungsseiten, 2FA- und Social-Ansicht sowie alle 5 Mails im Host gerendert (Themes tailwind und bootstrap, eigene SQLite-DB), einmal mit dem Paketstand `main`, einmal mit dem Branch.

| Kriterium / Aussage (Zitat) | Ergebnis | Nachweis |
|---|---|---|
| AK1 „keine Einstellung … alle deutschen Texte wie bisher in der Sie-Form“ | bestanden | Vergleichslauf `main` gegen Branch ohne Einstellung: kein Unterschied (Tokens ausgeblendet); im Diff von `lang/de` nur Ergänzungen, einzige Änderung `auth.throttle` (laut Spec) |
| AK1 „oder ein ungültiger Wert“ | bestanden | `AnspracheTest` (leer, null, `xyz`, Array): Login und 2FA-Mail; der Wert wählt nur den Sprachordner |
| AK2 „eine Seite … durchgehend die Du-Form“ | bestanden | Vergleichslauf mit `du`, ohne host-eigene Texte: keine Sie-Form in beiden Themes |
| AK2 „Meldung“ | bestanden | `artisan serve` mit `du`: Drosselung, Link angefordert, 2FA-Hinweis; übrige Meldungen über die geladenen Sprachdateien (keine Sie-Form), nicht einzeln ausgelöst |
| AK2 „Mail auf Deutsch“ | bestanden | alle 5 Mails samt Betreff gerendert und gelesen |
| AK3 „der vorhandene deutsche Text, nie ein Schlüssel“ | bestanden | Schlüssel und Platzhalter in `lang/de` und `lang-du/de` gleich (62 abweichende Texte); `AnspracheTest` |
| AK4 „gilt ihr Text in beiden Ansprachen“ | bestanden | `AnspracheTest`; im Host gewinnt `resources/lang/vendor/userauth/de` auch bei `du` |
| AK4 „die übrigen Texte folgen der Einstellung“ | bestanden | `AnspracheTest`, gleicher Lauf im Host |
| AK5 „alle englischen Texte dieselben wie bei `sie`“ | bestanden | Vergleichslauf englisch, `sie` gegen `du`: kein Unterschied |
| AK6 „findet bei `du` keine Sie-Form mehr“ | bestanden | `AnspracheTest` grün; eigene Suche ohne Fund |
| AK6 „schlägt an … in einer Sprachdatei“ | bestanden | Mutation in einer Kopie: neuer Sie-Text in `login.php`, in `global/de/auth.php` und in neuer Sprachdatei → jeweils rot |
| AK6 „oder fest in einer View bzw. im Code“ | bestanden | Mutation in View und PHP-Klasse → beide gemeldet |
| AK7 „`config:cache` und `view:cache`, dann erscheint die Du-Form“ | bestanden | `AnspracheTest`: eigene Anwendung mit echten Cache-Dateien, `.env` vorher gelöscht; im Host nicht wiederholt |
| Regel „Groß-/Kleinschreibung und Randleerzeichen zählen nicht“ | bestanden | Test mit ` DU ` |
| Regel „`userauth.anrede` … unabhängig“ | bestanden | Diff berührt `anrede` nicht |
| Regel „Texte stehen in den Sprachdateien, nie fest in Views oder PHP-Code“ | teilweise | keine festen Texte mit Anrede mehr; einzelne ohne Anrede bleiben fest, siehe Funde |
| Regel „Die Du-Fassung … enthält nur Texte, die sich unterscheiden“ | bestanden | `lang-du/de/*.php` gelesen, Rest kommt per `require` aus `lang/de` |
| Regel „`auth.throttle` … neutral formuliert“ | bestanden | HTTP: „Zu viele Anmeldeversuche. Bitte in 59 Sekunden erneut versuchen.“ |
| Nicht enthalten: andere Sprachen, Umschalten je Benutzer, Ablauf der Anmeldung | bestanden | nicht gebaut; neu auf Englisch nur die sechs Sätze, die vorher auch dort deutsch waren |

## Sicherheit
Keine neuen Routen, Eingaben oder Rechte. Der Wert wird nur mit `du` verglichen und fließt nicht in einen Pfad ein. Die neuen Sätze in den drei Anmelde-Views stehen in `{{ }}`.

## Regressionen
Grün, je einmal gelaufen: `AnspracheTest` (18 Tests), `PasswortAbgelaufenHinweisTest` (7), `EnglischeErfolgsmeldungenTest` (5), `LoeschDialogTest` (4), `Anmeldung/AnmeldungPerPasswortTest` (16). Ganze Suite nicht wiederholt (Angabe des Auftraggebers: grün). Kein neuer Eintrag in `storage/logs` durch den HTTP-Lauf. Kein Browser-Lauf: Es ändern sich nur vom Server gerenderte Texte.

## Funde: 0 muss, 1 sollte, 1 kann
- sollte: Feste deutsche Texte ohne Anrede in Views, entgegen dem Wortlaut der Spec-Regel, schon vor dem Branch vorhanden — z. B. `login/tailwind.blade.php:8`, Titel der Löschdialoge in `user|role|permission/index.blade.php`, `permission/rechtezeilen.blade.php:21,22,38`
- kann: Der Host hat eigene Kopien der Sprachdateien, zwei Texte darin siezen (`resources/lang/vendor/userauth/de/login.php:26`, `permission.php:25`). Mit `du` mischt der Host deshalb beide Formen — laut AK4 richtig und in der README beschrieben

## Neue Tasks: #5362 Texte/Views – Nacharbeit aus Review ansprache-du
## Fazit: freigegeben
