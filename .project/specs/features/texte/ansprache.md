<!-- spec-status: geprueft -->
# Ansprache der deutschen Texte (Sie oder Du)

## Zweck
Per Config `userauth.ansprache` (`USERAUTH_ANSPRACHE`, Standard `sie`) stehen alle deutschen Texte des Pakets in Sie- oder in Du-Form (#5356).

## Regeln
- Werte `sie` und `du`; Groß-/Kleinschreibung und Randleerzeichen zählen nicht. Jeder andere Wert, auch leer oder kein String, wirkt wie `sie`.
- Gilt für Seiten, Meldungen und Mails. `userauth.anrede` (Frau/Herr) ist davon unabhängig.
- Der Wert wird beim Start der Anwendung gelesen und wirkt auch mit `config:cache` und `view:cache`.
- Texte stehen in den Sprachdateien (`src/Resources/lang/<sprache>/`), nie fest in Views oder PHP-Code. Die Du-Fassung liegt in `src/Resources/lang-du/de/` und enthält nur Texte, die sich unterscheiden.
- Reihenfolge, der spätere Text gewinnt: deutscher Text des Pakets → Du-Fassung (nur bei `du`) → Text der Anwendung unter `lang/vendor/userauth/de/`.
- `auth.throttle` (global, ohne Namespace) ist neutral formuliert und braucht keine Du-Fassung.

## Akzeptanzkriterien
- **AK1** Gegeben keine Einstellung oder ein ungültiger Wert, wenn eine Seite oder Mail erscheint, dann stehen alle deutschen Texte wie bisher in der Sie-Form.
- **AK2** Gegeben `du`, wenn eine Seite, Meldung oder Mail auf Deutsch erscheint, dann steht dort durchgehend die Du-Form.
- **AK3** Gegeben `du` und ein Text ohne Du-Fassung, dann erscheint der vorhandene deutsche Text, nie ein Schlüssel.
- **AK4** Überschreibt eine Anwendung einzelne Texte unter `lang/vendor/userauth/de/`, dann gilt ihr Text in beiden Ansprachen; die übrigen Texte folgen der Einstellung.
- **AK5** Gegeben `du`, dann sind alle englischen Texte dieselben wie bei `sie`.
- **AK6** Ein Test findet bei `du` keine Sie-Form mehr und schlägt an, wenn ein neuer Sie-Text ohne Du-Fassung dazukommt, in einer Sprachdatei oder fest in einer View bzw. im Code.
- **AK7** Gegeben `du` und ein Start mit `config:cache` und `view:cache`, dann erscheint die Du-Form.
- **AK8** Gegeben eine Seite mit deutschem Text, wenn die Sprache Englisch ist, dann erscheint der Text auf Englisch; auf Deutsch bleibt der Wortlaut. Kein deutscher Text der Sprachdateien steht zusätzlich fest in einer View (#5362).

## Nicht enthalten
Andere Sprachen, Umschalten je Benutzer oder Anfrage, Änderungen am Ablauf der Anmeldung.
