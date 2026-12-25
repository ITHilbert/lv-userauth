# Vorprüfungen der Gruppe `web`

## Zweck
Passwortablauf (`EnforcePasswordPolicy`) und Abmelden alter Sitzungen ohne 2FA-Markierung (`TwoFactorMiddleware`) wirken in jeder Anwendung bei jedem echten Aufruf der Gruppe `web`, auch neben Paketen wie Sanctum, die den HTTP-Kernel beim Start ändern (#5171).

## Regeln
- Das Paket trägt beide Prüfungen in die Gruppe `web` von Router **und** HTTP-Kernel ein, gleich ob der Kernel vor den Paketen entsteht (`public/index.php`) oder danach (Befehlszeile, Testbench).
- Jede Prüfung steht genau einmal in der Gruppe, auch wenn die Anwendung sie selbst einträgt.
- Beim Eintragen bleiben Gruppen, Aliase und Priorität erhalten, die andere Pakete bis dahin am Router ergänzt haben.
- Hat der Kernel keine Gruppe `web`, wird dort nichts eingetragen und kein Fehler geworfen.
- Die Umleitung wegen abgelaufenem Passwort legt den Hinweis als `warning` in die Sitzung. Die Seite „Passwort ändern“ zeigt ihn genau einmal, auch wenn die Meldungs-View der Anwendung (`include.message`) `warning` selbst ausgibt.
- Der Hinweis kommt aus der Sprachdatei (`userauth::password.abgelaufen`) in der Sprache der Anwendung, auf Deutsch in Sie-Form. Die Anwendung kann ihn über ihre Sprachdateien ersetzen (#5186).

## Akzeptanzkriterien
- **AK1** Gegeben eine Anwendung mit userauth und Sanctum, deren Kernel vor den Paketen entsteht, wenn sie gestartet ist, dann enthält die Gruppe `web` des Routers beide Prüfungen je genau einmal – gleich ob Sanctum vor oder nach userauth lädt; dasselbe gilt, wenn der Kernel nach den Paketen entsteht.
- **AK2** Gegeben die Anwendung aus AK1 mit eingeschaltetem Passwortablauf und eine angemeldete Person mit abgelaufenem Passwort, wenn sie eine Seite der Gruppe `web` aufruft, dann wird sie auf `password.edit` umgeleitet – auch mit Routen- und Config-Cache; ist der Ablauf aus, bekommt sie die Seite.
- **AK3** Gegeben die Anwendung aus AK1 mit eingeschaltetem Zwei-Faktor und eine angemeldete Altsitzung ohne 2FA-Markierung, wenn eine Seite der Gruppe `web` aufgerufen wird, dann wird die Sitzung abgemeldet.
- **AK4** Gegeben ein anderes Paket, das vor userauth Middleware, Alias oder eigene Gruppe nur am Router einträgt, und ein Kernel vor den Paketen, wenn userauth startet, dann sind diese Einträge danach noch am Router vorhanden.
- **AK5** Gegeben eine Anwendung, die beide Prüfungen selbst in die Kernel-Gruppe `web` einträgt, wenn sie mit userauth und Sanctum gestartet ist, dann steht jede Prüfung genau einmal in der Gruppe `web`.
- **AK6** Gegeben eine Umleitung wegen abgelaufenem Passwort, wenn die Seite „Passwort ändern“ erscheint, dann steht der Hinweis genau einmal darauf – mit einer `include.message`, die `warning` nicht ausgibt, ebenso wie mit einer, die es tut; ohne `warning` in der Sitzung erscheint kein Hinweis.
- **AK7** Gegeben eingeschalteter Ablauf und ein abgelaufenes Passwort, wenn umgeleitet wird, dann kommt der Hinweis in der Sprache der Anwendung aus `userauth::password.abgelaufen` – auf Deutsch in Sie-Form, auf Englisch englisch, und mit eigenem Text der Anwendung deren Text. Setzt die Anwendung die Sprache erst in einer an `web` angehängten Middleware, zeigt die Seite „Passwort ändern“ den Hinweis trotzdem in dieser Sprache.
- **AK8** Gegeben die Seite „Passwort ändern“, wenn sie erscheint, dann kommt der Einleitungssatz in der Sprache der Anwendung aus `userauth::password.header_change_text` – auf Deutsch in Sie-Form.
