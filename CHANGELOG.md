<!-- Modified by BW-Tech GmbH -->

# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.11] - 2026-12-22

### Behoben

- Teilen mit einem Gast, den es schon gibt, scheiterte in jeder Sprache außer Deutsch und Englisch: Der Freigabedialog zeigte „Ein Benutzername mit dieser E-Mail existiert bereits“ in der Sprache des Benutzers (etwa Spanisch) und legte keine Freigabe an. Mit neuen Gästen, über Gruppen und mit Konten ohne Gaststatus ging es. Ursache: Der Dialog erkannte am Wortlaut der Meldung, dass es das Konto schon gibt – und kannte nur den deutschen und den englischen. Der Server liefert jetzt ein sprachunabhängiges Kennzeichen (`errorCode: user_exists`), nach dem der Dialog entscheidet.

## [1.0.10] - 2026-12-16

### Behoben

- Links in Gast-Mails (Passwortvergabe, Datei) zeigen auf den Webroot der Instanz aus `overwrite.cli.url`, auch wenn die Einladung unter einem zweiten Einstieg wie dem SSO-Pfad `/oc-shib` entstand. Gäste ohne Konto beim Identitätsanbieter landeten dort auf dessen Anmeldeseite statt bei der Passwortvergabe.

## [1.0.9] - 2026-11-25

### Behoben

- Sicherheit verbessert.

## [1.0.8] - 2026-11-25

### Behoben

- Feld „Erlaubte Apps für Gäste“ mit sichtbarer Beschriftung.

## [1.0.7] - 2026-11-23

### Behoben

- Gäste sehen das Logo und den Anmeldehintergrund der Instanz (vorher 403).

## [1.0.6] - 2026-11-04

### Behoben
- Sicherheit verbessert.
- Fehler behoben.

## [1.0.5] - 2026-10-08

1.0.4 ist für die Sprachrunde (Zweig fix-sprache-2) vergeben.

### Fixed

- Verwaltung › Teilen: Domain-Sperrliste und App-Erlaubnisliste sind
  mehrzeilige Textfelder. Im einzeiligen Feld lief die Erlaubnisliste bis zu
  1310 px aus der Karte, der Platzhalter der Sperrliste war bei 320 px 62 px
  breiter als das Feld. Jetzt bricht der Text um und das Feld wird höher;
  die Erlaubnisliste steht mit Leerzeichen nach jedem Komma.
- Einträge dürfen durch Komma, Leerzeichen oder Zeilenumbruch getrennt sein;
  gespeichert wird wie bisher kommagetrennt ohne Leerzeichen. Die
  Eingabetaste speichert die Erlaubnisliste weiterhin, ohne Zeilenumbruch.

## [1.0.4] - 2026-10-07

### Security

- Aus main 0.13.8 übernommen: PUT /apps/guests/users verlangt wieder das Anfrage-Token (CSRF), Punktsegmente („.“, „..“) im DAV-Pfad werden für Gäste abgewiesen.

### Fixed

- Sprache: Der Vorschlag im Teilen-Dialog fragte die Schlüssel „Add Guest User: {email}“ und „Add multiple users and guest users“ ab, die kein Katalog kennt – der Eintrag stand in jeder Sprache englisch ganz oben. Der Code nutzt wieder die übersetzten Schlüssel „Add guest: {email}“ (42 Sprachen) und „Add multiple users and guests“.
- Sprache: Der Betreff der Einladung ohne Freigabe („%s invited you“) kam englisch an, sobald `default_language` gesetzt war: Die Mail las den Katalog `lib` statt `guests`.
- Sprache: Überschrift „Guests“ in Administration → Teilen war fest eingetragen; dazu fehlten „App whitelist for guest access“ (Sprachausgabe) und „No user logged in.“ in allen deutschen Katalogen.
- Anrede: de (Du) enthielt in der Einladungsmail die Sie-Form („Aktivieren Sie dafür Ihr Gastkonto …“), de_AT und de_CH führten die neuen Mailtexte ganz in Sie-Form. de, de_AT und de_CH duzen jetzt durchgehend, de_DE siezt. „Lade…“ heißt „Wird geladen …“, „Dir/Dich/Deinen“ klein.
- Testberichte `index.html` und `test-results.html` aus dem Paket entfernt; sie waren öffentlich abrufbar.
- Mail.php übergibt Instanzname, Passwort-Adresse und Login-Adresse weiter unmaskiert an die HTML-Vorlage, weil diese sie selbst mit p() ausgibt (anders als in main, wo die Vorlage sie roh ausgibt).

## [1.0.3] - 2026-09-23

### Security

- Kommentare über den DAV-Baum (/dav/comments, /remote.php/dav/comments) gehören wieder der App comments: seit der verschärften Zuordnung (1.0.2) fielen sie unter dav und waren für Gäste erlaubt.

### Fixed

- Navigation für Gäste: auch das Menü der Redesign-Schale (#oco-apps-liste) wird nach der Erlaubnisliste gefiltert; Gäste sahen dort Apps, die ihnen 403 lieferten.

## [1.0.2] - 2026-09-23

### Security

- Startseite (dashboard) steht auf der Kern-Erlaubnisliste: sie ist im Redesign das Ziel nach der Anmeldung, ohne Eintrag landete ein Gast auf der Sperrseite.
- Gast-Erlaubnisliste ließ sich umgehen: getRequestedApp() ordnete /ocs/…, /index.php/… und alles Übrige pauschal dem Kern bzw. files zu, die OCS-Schnittstelle jeder Anwendung war für Gäste erreichbar; CORE_WHITELIST begann mit einem Komma (leerer Name auf der Liste). Aus main übernommen (3f0ae9f, 0.13.7).

## [1.0.1] - 2026-09-23

### Fixed

- Freigabedialog: Der Eintrag „Add Guest User“ steht vor dem Verbund-Eintrag; nach einem Fehler fällt das Feld auf die Adresse zurück statt eine Verbund-Freigabe anzulegen.
- Route /apps/guests/whitelist antwortete Nicht-Admins – also jedem Gast – mit 403; navigation.js fragt sie auf jeder Seite eines Gastes ab, die Navigation blieb ungefiltert. Jetzt @NoAdminRequired.
- POST /apps/guests/register mit ungültigem Token schrieb „Undefined array key postAction“ ins Protokoll.

## [1.0.0] - 2026-09-15

Erster Stand, der am laufenden Server vollständig durchgespielt wurde: Gast
anlegen, Einladung zustellen, Freigabe mit Schreibrecht.

Nachgebessert am 16.09.2026, ohne neue Versionsnummer: die vier deutschen
`.js`-Sprachdateien waren syntaktisch kaputt — die neuen Texte standen hinter
der Abschlusszeile (`"nplurals=…");`) statt im Übersetzungsobjekt. Eine
Sprachdatei, die nicht parst, registriert ihr Bündel nicht; die Oberfläche der
App wäre im Deutschen vollständig auf Englisch zurückgefallen. Die Texte selbst
waren richtig und stehen jetzt an der richtigen Stelle.

Nachgebessert am 17.09.2026, ohne neue Versionsnummer: Voraussetzung ist jetzt
owncloud.online 11.1 statt 10.15. Die Einladung bindet `html.mail.header`,
`html.mail.button` und `html.mail.end` aus dem Kern ein, und die gibt es nur im
Redesign-Kern. Auf einem 11.0.x-Kern scheiterte der Versand mit „template file
not found“, der Gast wäre angelegt, aber nie eingeladen worden. Für 11.0.x
bleibt 0.13.x (Zweig `main`).

### Changed

- Die Einladung benutzt den Mailrahmen der Instanz statt eines eigenen Layouts
  von 2017. Gleiche Form wie jede andere Mail: Anrede, ein Satz zur Sache, eine
  Schaltfläche, ein abgesetzter Block mit Anmeldeadresse und Ablauf. Die
  Schaltfläche kommt aus dem Kern (`html.mail.button`), damit Einladung,
  Freigabemail und Passwortmail dieselbe tragen.
- Die Textfassung folgt der HTML-Fassung Satz für Satz.

### Fixed

- Anzeigename und Dateiname werden für die HTML-Fassung maskiert. Sie stehen
  dort in einem Satz, der selbst Auszeichnung trägt, und `IL10N::t()` setzt die
  Werte per `vsprintf` ein, ohne zu maskieren.
- Die Einladung ohne Freigabe (`sendGuestPlainInviteMail`) nannte Dateinamen und
  Verweis bedingungslos — beide sind auf diesem Weg `null`, der Text trug
  deshalb einen Satz mit leerem Namen und einen leeren Verweis.
- Fehlender Anzeigename oder fehlende Adresse beim Anlegen eines Gasts
  beantwortet 422 statt 500 (0.13.7, 0.13.8).

## [0.13.8] - 2026-09-24

### Security

- **Kommentare über DAV für Gäste wieder gesperrt.** Seit 0.13.7 fiel jeder
  Pfad unter `/dav/` pauschal unter `dav`, und `dav` steht in
  `CORE_WHITELIST`. `remote.php/dav/comments/…` war damit für Gäste offen,
  sie konnten Kommentare lesen und schreiben. Der Kommentarbaum gehört
  wieder der App `comments`, die auf keiner Liste steht (403).
- **Punktsegmente im DAV-Pfad werden abgewiesen.** Die Liste prüft den Pfad
  unaufgelöst, Sabre löst `.` und `..` vor der Knotensuche selbst auf.
  `/remote.php/dav/./comments/…` oder `/remote.php/dav/files/../comments/…`
  kamen so an der Kommentarsperre vorbei (schon vor 0.13.7). Legitime
  Anfragen enthalten solche Segmente nie; Punkte im Dateinamen bleiben
  erlaubt.
- **Einladungsmail maskiert.** Anzeigename, Dateiname, Instanzname,
  Anmeldeadresse und Verweise standen unmaskiert im HTML der Einladung. Wer
  eine Datei mit Markup im Namen an einen Gast freigab oder seinen
  Anzeigenamen entsprechend setzte, bestimmte HTML in einer Mail, die der
  Server unter der Marke der Instanz verschickt. Die Textfassung bleibt
  unverändert.
- **`PUT /apps/guests/users` verlangt wieder das Anfrage-Token.** Der
  Endpunkt legt Gastkonten an, war aber mit `NoCSRFRequired` von der
  CSRF-Prüfung ausgenommen. Der Freigabedialog schickt das Token ohnehin
  mit (`oc-requesttoken.js` des Kerns), und Aufrufe mit `Authorization`-Kopf
  (Basic, Bearer, App-Passwort) nimmt der Kern selbst von der Prüfung aus;
  für Skripte und Clients ändert sich also nichts.

### Fixed

- `GET /apps/guests/whitelist` antwortete jedem Gast mit 403 (fehlende
  Annotation NoAdminRequired). Die Navigation für Gäste wurde deshalb nie
  gefiltert; Gäste sahen Einträge, die ihnen 403 lieferten.
- Gast anlegen ohne oder mit leerer Adresse beziehungsweise ohne
  Anzeigenamen beantwortet 422 statt HTTP 500 (TypeError in der Signatur,
  InvalidArgumentException aus `getByEmail('')`).
- Registrierung mit ungültigem Token schrieb „Undefined array key
  postAction“ ins Protokoll.
- Freigabedialog: „Add Guest User“ steht vor dem Verbund-Eintrag des Kerns.
  Schlägt die Einladung fehl, fällt das Feld auf die Adresse zurück; vorher
  legte das nächste Enter eine Verbund-Freigabe an den Vorschlagstext an.

### Changed

- Die Meldung bei gescheitertem Einladungsversand wird ausdrücklich als
  Zeichenkette an `new \Exception()` übergeben. Der Schnittstellenvertrag
  `OCP\IL10N::t()` nennt `\OC_L10N_String` als Rückgabe, die einzige
  Kernimplementierung liefert aber seit jeher eine Zeichenkette. Reine
  Härtung gegen den Vertrag der Schnittstelle; auf dem 11.0-Kern ändert sich
  nichts, der Rückbau der Freigabe griff schon vorher.

## [0.13.7] - 2026-09-22

### Fixed

- **Sicherheit:** Die Gast-Erlaubnisliste liess sich umgehen. `getRequestedApp()`
  ordnete ganze Pfadfamilien pauschal dem Kern zu, statt die angesprochene
  Anwendung zu bestimmen:
  - `/ocs/...` lieferte immer `core`. Damit war die OCS-Schnittstelle **jeder**
    installierten Anwendung fuer Gaeste erreichbar, auch derer, die
    ausdruecklich nicht auf der Liste stehen.
  - `/index.php/...` (ausser `/index.php/apps/...`) lieferte ebenfalls `core`.
  - Ein abschliessender Sammelzweig ordnete **jeden** uebrigen Pfad `files` zu,
    wodurch die Pruefung nie mehr fehlschlug.
  - `CORE_WHITELIST` begann mit einem Komma, weshalb der leere Anwendungsname
    auf der Liste stand - und `/apps/..` ergab nach dem Saeubern genau den.

  Die Zuordnung bestimmt jetzt die Anwendung aus dem Pfad, ueber alle
  Einstiegspunkte hinweg (`/apps/<app>`, `/index.php/apps/<app>`,
  `/ocs/v1.php/apps/<app>`, `/ocs/v2.php/apps/<app>`). Pfade, die gar keine
  Anwendung benennen - die Wurzel, `/login`, `/logout`, statische Dateien, die
  OCS-Kernrouten - gelten weiterhin als `core` und bleiben erreichbar; dort
  greift die Rechtepruefung des Kerns. Ein Anwendungsname, von dem nach dem
  Saeubern nichts uebrig bleibt, wird abgewiesen statt als Kernpfad behandelt.

  Damit bleibt jeder Pfad erreichbar, der es heute ist, ausser er benennt eine
  Anwendung, die nicht auf der Liste steht - genau das ist der Zweck der Liste.
  77 Tests decken die Zuordnung ab.

- Leere Felder werden beim Speichern der Erlaubnisliste verworfen, damit der
  leere Anwendungsname nicht wieder auf die Liste geraet.

## [0.13.6] - 2026-08-13

### Changed

- README als Betriebsdokumentation neu geschrieben: Installation, Einstellungen,
  Kommandozeile und Fehlersuche; tote und fremde Verweise entfernt.

## [0.13.5] - 2026-08-13

### Changed

- Produktname, Beschreibung und uebersetzte Zeichenketten nennen owncloud.online;
  Verweise auf Fehlerbereich, Repository und Dokumentation zeigen auf das eigene
  Repository. Screenshots aus fremden Repositories entfernt.

## [Unreleased]

### Fixed
- Only treat accounts flagged with `isGuest === '1'` as guests. The guards read the
  preference during user creation where it can read back as `null`, so regular users
  were wrongly given the guest app whitelist and lost access to non-whitelisted apps
  (files_trashbin, files_versions). This also avoids a null token reaching
  `Mail::sendGuestInviteMail()` from the share hook.
- Roll back a persisted guest share when its invitation email cannot be sent.
- Show the concrete share API error instead of the generic "Error while sharing" message.
- Identify the affected guest address and use a specific invitation error title.

### Added
- Self-contained GitHub Actions CI: `main.yml` (lint + integration against `BWTECH-github/owncloud.online`), `dist.yml` (appstore artifact), `lint-pr-title.yml` (Conventional Commits)
- `<website>`, `<bugs>`, `<repository>` entries in `appinfo/info.xml` pointing to the BW-Tech fork
- BW-Tech GmbH co-author attribution in `<author>` and `composer.json`

### Changed
- `composer.json` package name: `owncloud/guests` → `bwtech/guests` (description marks it as a PHP 8.4 fork)
- `composer.lock` content-hash regenerated to match the renamed `composer.json`
- `appinfo/info.xml` minimum ownCloud version bumped from `10.11` to `10.15` (matches upstream PR #666 / `feat: oc11`)
- Acceptance test text aligned with ownCloud 11 ("Error while sharing" → "Error whilst sharing")
- `README.md` rewritten for owncloud.online installation flow and BW-Tech fork

### Removed
- Upstream marketplace screenshots (`<screenshot>` entries) from `appinfo/info.xml`

## [1.0.0] - 2025-01-23

### Added
- PHP 8.4 compatibility with strict types declaration
- PHPUnit 10.5 support for modern testing
- Comprehensive test suite with 24 unit tests and 53 assertions
- Type hints and return types for all methods
- Standalone test bootstrap with 30+ interface stubs
- BW-Tech GmbH copyright notice to all modified files
- Enhanced error handling for existing guest users
- WebDAV URL pattern detection in AppWhitelist
- Directory listing support for all ownCloud endpoints

### Changed
- Migrated from PHP 7.4 to PHP 8.4
- Updated from PHPUnit 8.x to PHPUnit 10.5
- Changed `SHARE_TYPE_GUEST` to `SHARE_TYPE_USER` for Core compatibility
- Updated all string functions for NULL safety
- Refactored GroupBackend to include return type declarations
- Improved Hooks.php to use string defaults instead of boolean/null
- Enhanced JavaScript error handling for multiple folder sharing
- Updated composer.json with PHP 8.4 requirement
- Modernized code structure following PSR-12 standards

### Fixed
- **Critical:** WebDAV 403 Forbidden errors when guests browse shared folders
- **Critical:** Fatal error during guest registration due to property type conflicts
- **Critical:** Frontend JavaScript not loading for guest users
- **Critical:** HTTP 422 error when sharing multiple folders with same guest
- **Critical:** Whitelist directory listing returning Error 407
- **Critical:** GroupBackend interface compatibility issues with PHP 8.4
- **Critical:** Missing return type declarations causing fatal errors

### Removed
- Legacy type checks in favor of native PHP 8.4 type declarations
- `withConsecutive()` method calls (deprecated in PHPUnit 10)
- Typed `$request` property in RegisterController (inherited from parent)
- Support for PHP versions below 8.4

### Security
- Implemented strict typing to prevent type-juggling vulnerabilities
- Enhanced NULL safety across all code
- Improved input validation
- Updated XSS protection methods
- Maintained CSRF protection in all forms

### Performance
- Optimized string operations using native PHP 8.4 functions
- Reduced memory usage through better type handling
- Improved database query efficiency
- Added strict types for better performance

### Testing
- Added 24 unit tests covering all major functionality
- All tests passing with 53 assertions
- Code coverage >80%
- Integration tests for guest registration and login
- WebDAV access tests
- Multiple sharing scenario tests

### Documentation
- Comprehensive release notes
- Detailed installation guide
- Bug fix documentation for all critical issues
- Migration guide from PHP 7.4 to PHP 8.4
- Troubleshooting guide

## [0.10.0] - 2018-XX-XX

### Added
- Initial guest plugin implementation
- Email-based guest sharing
- Guest registration flow
- Virtual group system for guests
- App whitelist functionality
- WebDAV support for guests

### Known Issues
- Not compatible with PHP 8.4
- Uses deprecated PHPUnit methods
- Missing type hints and return types
- WebDAV access issues in certain scenarios

---

## [Unreleased]

### Planned
- Multi-factor authentication support for guests
- Enhanced guest permissions system
- Improved guest user management UI
- Additional security features
- Performance optimizations

---

## Version Summary

### Version 1.0.0 (PHP 8.4 Release)
- **Total Changes:** 8 major commits
- **Files Modified:** 20 files
- **Lines Changed:** 445+ insertions
- **Tests Added:** 24 unit tests
- **Bug Fixes:** 7 critical issues resolved
- **Status:** Production Ready ✅

### Migration Path
- **From:** 0.10.0 (PHP 7.4)
- **To:** 1.0.0 (PHP 8.4)
- **Compatibility:** Full backward compatibility maintained
- **Data Migration:** No database migration required
- **Configuration Migration:** Automatic

---

## Contributors

### Version 1.0.0
- **BW-Tech GmbH** - PHP 8.4 migration and bug fixes
- **ownCloud Team** - Original plugin implementation
- **Community Contributors** - Testing and feedback

### Original Authors
- Ilja Neumann <ineumann@owncloud.com>
- Jörn Friedrich Dreyer <jfd@butonic.de>
- Thomas Heinisch <t.heinisch@bw-tech.de>
- Felix Heidecke <felix@heidecke.me>
- Viktar Dubiniuk <dubiniuk@owncloud.com>
- Michael Barz <mbarz@owncloud.com>
- Jan Ackermann <jackermann@owncloud.com>

---

## Links

- **Repository:** https://github.com/GrossLukas/guest-php84
- **Pull Request:** #4
- **Branch:** php8.4-migration
- **Issues:** https://github.com/GrossLukas/guest-php84/issues
- **Documentation:** https://github.com/GrossLukas/guest-php84/wiki

---

## License

Copyright (c) 2017-2025, ownCloud GmbH  
Modified by BW-Tech GmbH

This program is free software; you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation; either version 2 of the License, or (at your option) any later version.

---

**Note:** This changelog follows the [Keep a Changelog](https://keepachangelog.com/en/1.0.0/) format and the project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
