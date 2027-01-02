# Tests

Prüfen die Stellen des CMS, an denen ein Fehler Daten kostet und nicht sofort auffällt: Speichern, Freigaben, API, Cache.

    C:\xampp\php\php.exe _dev\tests\run.php            alle Tests (etwa drei Minuten, 20 gleichzeitig)
    C:\xampp\php\php.exe _dev\tests\run.php save site  nur einzelne
    C:\xampp\php\php.exe _dev\tests\run.php -v         auch bestandene Prüfungen anzeigen

| Name | Datei | prüft |
|---|---|---|
| `save`, `save-strict` | `save.php` | `cbPostSave()`: jeder Schreibbefehl scheitert einmal, danach müssen Datenbank und Dateien unverändert sein. `strict` = strenger SQL-Modus |
| `autoload` | `autoload.php` | Klassen aus `admin/src` laden, Namespace passt zum Pfad, Ordner gesperrt |
| `transaction` | `transaction.php` | `cbTransaction()`, Abbruch mitten im Speichern, Dateien wiederherstellen |
| `index` | `index.php` | Index-Felder |
| `cache` | `cache.php` | Inhalte werden nie als PHP ausgeführt, `cachetime = never`, Leeren je Beitrag und Template (`CacheCleaner`), keine Angaben über Besucher in der Datenbank (Migration 021) |
| `clienturl` | `clienturl.php` | Adresse der Website aus Protokoll, Domain und Port (`ClientUrl`), Ersatz durch `C_FRONTEND_URL`, `cbClientUrl()` in Templates, auch bei einer Störung |
| `data` | `data.php` | `cbData()` und `cbRaw()`: Sichtbarkeit, Vorschau, Passwortfelder, `details`, Zwischenspeicher, Datenbankfehler |
| `preload` | `preload.php` | Vorladen in Listen: richtige Werte, Anzahl der Abfragen, verschachtelte Listen, Vorschau, Datenbankfehler |
| `options` | `options.php` | `cbData()`: Optionen für Text, Datum, Zahlen, Dateien, Relationen und Templates |
| `website` | `website.php` | `index.php` der Website mit `website.txt` verglichen: Adresse, Sichtbarkeit, Wahl des Templates, Variablen im Template, Vorschau, Cache samt Kopfzeilen, Störungen |
| `websitelists` | `websitelists.php` | `cbTemplate()` mit Abfrage, mit `websitelists.txt` verglichen: Suchbedingungen, Verknüpfungen, Sortierung, Schleife, `cbList()`, Cachezeit |
| `site` | `site.php` | Installation, Anmeldung, Formulare, Freigaben, Einchecken, API |
| `versions` | `versions.php` | Versionsverlauf: sichern, ansehen, wiederherstellen, auch nach Änderungen an Feldern |
| `fields` | `fields.php` | Feldtypen speichern: Checkbox, Kommazahl, Passwort, Mehrfachauswahl, Datum; Passwort auch in Absätzen, Arbeitskopien, Versionen und API |
| `unique` | `unique.php` | „Muss einzigartig sein“ je Feldtyp: doppelte, eigene, leere und private Werte, Absätze, Dateien |
| `search` | `search.php` | Suche in Benutzern, Rollen, Regeln, Templates usw.: Operator „Enthalten in“, „Gesetzt“ und „Nicht gesetzt“, eingeschleustes SQL |
| `fieldsave` | `fieldsave.php` | Einstellungen eines Feldes (`Field\FieldService`): je Feldtyp gespeicherte Werte und Meldungen, Umbenennen, Relationen, Systemfelder, Wasserzeichen, Datenbankfehler in jedem einzelnen Schritt |
| `fieldpages` | `fieldpages.php` | HTML und Weiterleitungen der Seiten für Felder (je Feldtyp neu, lesen, bearbeiten, Eingabefehler), Struktur, Regel-Zuweisung und „Thumbnails neu erzeugen“ für Admin, Superadmin und Benutzer mit weniger Rechten, dazu jeder gemerkte Reiter, mit `fieldpages.txt` verglichen |
| `fieldlabels` | `fieldlabels.php` | Klasse `FieldLabel`: Vorgaben aller Sprachen, eigene Namen bleiben, Seiten des Backends je Sprache, Speichern ändert den Namen nicht ungewollt |
| `installlang` | `installlang.php` | Installer: jeder Text übersetzt, Platzhalter und HTML gleich, Wahl der Sprache |
| `fieldtabs` | `fieldtabs.php` | Klasse `FieldTabs`: Reiter je Feldtyp und Systemfeld, offener Reiter, zu jedem Reiter eine Vorlage und keine Vorlage ohne Reiter; Schriftfarbe `cbContrastColor()` |
| `containersetup` | `containersetup.php` | Container einrichten: Felder löschen samt Inhalten, Dateien, Gegenstücken und Verweisen, Struktur und Regel-Zuweisung speichern, Thumbnails in Schritten neu erzeugen, Rechte je Aktion (auch ohne Knopf abgeschickt), Datenbankfehler |
| `htmlfilter` | `htmlfilter.php` | Filter für HTML aus dem Editor (`cbHtmlFilter()`): was unverändert bleibt, unerlaubte Tags, Attribute und Adressen, kaputtes HTML, automatische Links, 100.000 zufällige Eingaben |
| `contentedit` | `contentedit.php` | HTML der Bearbeiten-Maske (`cbContentEdit()`): Tabs und je Feldtyp jede Einstellung, Zeichen für Zeichen mit `contentedit.txt` verglichen, samt PHP- und Datenbankmeldungen |
| `contentview` | `contentview.php` | HTML der Lesen-Ansicht (`cbContentView()`): Tabs, je Feldtyp jede Einstellung, leere Felder ausblenden, Änderungen einer Arbeitskopie, mehrere Felder hintereinander, Datenbankfehler, mit `contentview.txt` verglichen |
| `validatefield` | `validatefield.php` | Prüfung der Eingaben (`cbValidateField()`): je Feldtyp viele Werte mit jeder Einstellung, Absätze, Datenbankfehler, mit `validatefield.txt` verglichen |
| `users` | `users.php` | Benutzer: anlegen, Einladung, Eingabefehler, bearbeiten, neue E-Mail-Adresse, Konten in mehreren Mandanten, Papierkorb, was Benutzer mit welchem Gruppen-Recht dürfen, Datumsangaben, Datenbankfehler |
| `userpages` | `userpages.php` | HTML und Weiterleitungen aller Benutzer-Seiten für Admin, Superadmin und Benutzer mit weniger Rechten, mit `userpages.txt` verglichen |
| `superadmins` | `superadmins.php` | Superadmins: anlegen, Einladung, Eingabefehler, bearbeiten, neue E-Mail-Adresse, Papierkorb, kein Zugriff für Admins |
| `superadminpages` | `superadminpages.php` | HTML und Weiterleitungen aller Superadmin-Seiten, mit `superadminpages.txt` verglichen |
| `clients` | `clients.php` | Mandanten: anlegen, Eingabefehler, bearbeiten, Papierkorb, endgültig löschen samt Benutzern, Feldern, Freigaben und Dateien, kein Zugriff für Admins |
| `clientpages` | `clientpages.php` | HTML und Weiterleitungen aller Mandanten-Seiten, mit `clientpages.txt` verglichen |
| `api` | `api.php` | API für Beiträge: blättern, sortieren, filtern, Fehlermeldungen, Dateien hochladen, austauschen, umbenennen und löschen, auch in Absätzen |
| `apis` | `apis.php` | API-Zugänge: anlegen samt Schlüsselpaar, Private Key einmal abholen, Anmeldung an der API mit dem Schlüssel, Eingabefehler, bearbeiten, Papierkorb, Rechte, kein Zugriff für Superadmins und Benutzer |
| `apipages` | `apipages.php` | HTML und Weiterleitungen aller API-Seiten, mit `apipages.txt` verglichen |
| `profile` | `profile.php` | Profil: eigene Angaben, Eingabefehler, neue E-Mail-Adresse samt Bestätigung, neues Passwort mit allen Folgen, Sperre, Datenbankfehler |
| `profilepages` | `profilepages.php` | HTML und Weiterleitungen des Profils samt Zwei-Faktor-Anmeldung, mit `profilepages.txt` verglichen |
| `securitypages` | `securitypages.php` | HTML und Weiterleitungen der Seite „Sicherheit“ samt Liste der Konten ohne Zwei-Faktor-Anmeldung, mit `securitypages.txt` verglichen |
| `roles` | `roles.php` | Rollen: jedes Recht speichern und auslesen (`RoleService`, `cbPermission()`), nur eigene Rechte vergeben, Workflows, Papierkorb, Zugriff je Aktion, Änderungen gelten sofort, Rolle einer Gruppe |
| `access` | `access.php` | Klassen `Rights` und `Access` entscheiden wie die früheren Funktionen (Kopien in `access_old.php`) |
| `liststate` | `liststate.php` | Klasse `ListState`: Sortierung, Reihenfolge, Einträge pro Seite und Seite merken, prüfen und zurücksetzen, auch mit den Angaben der Gruppen |
| `rolepages` | `rolepages.php` | HTML und Weiterleitungen aller Rollen-Seiten für Admin und Benutzer mit weniger Rechten, Zeichen für Zeichen mit `rolepages.txt` verglichen |
| `groups` | `groups.php` | Gruppen: jede Angabe speichern, Eingabefehler, Eltern und Tiefe, Papierkorb samt Benutzern, Rechte je Aktion (auch ohne Knopf abgeschickt), Datenbankfehler, Superadmin, Suche, Aufklappen |
| `grouppages` | `grouppages.php` | HTML und Weiterleitungen aller Gruppen-Seiten für Admin, Superadmin und Benutzer mit weniger Rechten, mit `grouppages.txt` verglichen |
| `rulefolders` | `rulefolders.php` | Regel-Ordner: jede Angabe speichern, Eingabefehler, Eltern und Tiefe, Papierkorb samt Regeln und Zuweisungen, zugewiesene Regeln schützen den Ordner, Rechte je Aktion (auch ohne Knopf abgeschickt), Datenbankfehler, Suche, Aufklappen |
| `rulefolderpages` | `rulefolderpages.php` | HTML und Weiterleitungen aller Seiten der Regel-Ordner für Admin und Benutzer mit weniger Rechten, mit `rulefolderpages.txt` verglichen |
| `rules` | `rules.php` | Regeln: jede Angabe speichern, Eingabefehler, in einen anderen Ordner verschieben, Papierkorb samt Zuweisungen, Rechte je Ordner und Aktion (auch ohne Knopf abgeschickt), Anzeige des Codes, Datenbankfehler |
| `rulepages` | `rulepages.php` | HTML und Weiterleitungen aller Regel-Seiten für Admin und Benutzer mit weniger Rechten, mit `rulepages.txt` verglichen |
| `containers`, `containers-media` | `containers.php` | Beitragsarten und Medien-Ordner (dieselben Prüfungen für beide, laufen gleichzeitig): jede Angabe speichern, Standardfelder und Struktur neuer Container, Eingabefehler, Eltern und Tiefe, Papierkorb samt Beiträgen, Dateien, Aufträgen und Verweisen in Feldern, Rollen und Abfragen, Rechte je Aktion (auch ohne Knopf abgeschickt), Datenbankfehler, Suche, Aufklappen |
| `containerpages` | `containerpages.php` | HTML und Weiterleitungen aller Seiten der Beitragsarten und Medien-Ordner für Admin und Benutzer mit weniger Rechten, mit `containerpages.txt` verglichen |
| `templatefolders` | `templatefolders.php` | Template-Ordner: jede Angabe speichern (auch Versionen und Cache), Eingabefehler, Eltern und Tiefe, Papierkorb samt Templates, Versionen, Dateien und Verweisen in Beiträgen, Rechte je Aktion (auch ohne Knopf abgeschickt), Datenbankfehler, Suche, Aufklappen |
| `templatefolderpages` | `templatefolderpages.php` | HTML und Weiterleitungen aller Seiten der Template-Ordner für Admin und Benutzer mit weniger Rechten, mit `templatefolderpages.txt` verglichen |
| `templates` | `templates.php` | Templates und Abfragen: jede Angabe und die Datei speichern, Eingabefehler, verschieben, Versionen anlegen, begrenzen und wiederherstellen, Cache leeren, Papierkorb, Rechte je Ordner und Aktion (auch ohne Knopf abgeschickt), Suche im Code, Datenbankfehler |
| `templatepages` | `templatepages.php` | HTML und Weiterleitungen aller Template-Seiten für Admin und Benutzer mit weniger Rechten, mit `templatepages.txt` verglichen |
| `workflows` | `workflows.php` | Workflows: jeder Übergang direkt und mit Freigabe, Eingabefehler, Papierkorb, genutzte Workflows bleiben, Rechte je Aktion (auch ohne Knopf abgeschickt), Datenbankfehler, Suche |
| `workflowpages` | `workflowpages.php` | HTML und Weiterleitungen aller Workflow-Seiten für Admin und Benutzer mit weniger Rechten, mit `workflowpages.txt` verglichen |
| `approvals` | `approvals.php` | Freigabe-Prozesse: Stufen und Prüfer speichern, Eingabefehler, wann offene Anfragen von vorn beginnen, Papierkorb, genutzte Prozesse bleiben, Rechte je Aktion, Datenbankfehler |
| `approvalpages` | `approvalpages.php` | HTML und Weiterleitungen aller Seiten der Freigabe-Prozesse für Admin und Benutzer mit weniger Rechten, mit `approvalpages.txt` verglichen |
| `toggle` | `toggle.php` | Aufklappen in den Übersichten von Beiträgen, Medien und Einstellungen: nur mit Zugriff auf Container oder Bereich, nichts aus anderen Mandanten. Dasselbe für den Auswahl-Dialog und die Listenfelder von Links und Relationen, verknüpfte Beiträge bleiben beim Speichern erhalten, eingeschleuste nicht (auch über die API, mit Regeln, beim Wiederherstellen einer Version und bei der Freigabe von Arbeitskopien) |
| `shortcuts` | `shortcuts.php` | Esc, E, N und Strg+S führen bei Superadmins, Mandanten, Rollen, Gruppen, Regel-Ordnern, Workflows und Freigabe-Prozessen auf die richtige Seite |
| `content` | `content.php` | Beitragsbereich: Übersicht, Spalten, Suche, Export, Löschen, Papierkorb, Rechte, Medien |
| `postpages` | `postpages.php` | HTML und Weiterleitungen aller Seiten der Beiträge und Medien-Einträge (Übersicht, Suche, Papierkorb, Ansicht, Maske, Versionen, Auschecken und Freigabe) für Admin, Superadmin und Benutzer mit weniger Rechten, mit `postpages.txt` verglichen |
| `relationpages` | `relationpages.php` | HTML und Weiterleitungen des Auswahl-Dialogs für Links und Relationen (Übersicht, Suche, Medien, mehrere Container) samt Benutzern mit weniger Rechten, mit `relationpages.txt` verglichen |
| `searchparts` | `searchparts.php` | Suchmaske: Zeilen und Eingabefelder (`ajax/searchAnd.php`, `searchOr.php`, `searchField.php`) bekommt nur, wer die Suchseite des Bereichs öffnen kann, und nur dieselben Felder wie dort |
| `searchfields` | `searchfields.php` | Durchsuchbare Felder je Bereich: Reihenfolge, Namen, Typen und Auswahlwerte, andere Mandanten, viele Personen, Datenbankfehler, mit `searchfields.txt` verglichen |
| `searchresults` | `searchresults.php` | Suchergebnisse bei Rollen, Workflows, API-Zugängen, Mandanten, Regeln, Templates, Benutzern und Superadmins: jedes Feld mit jedem Vergleich, ein- und ausgeschlossen, mit `searchresults.txt` verglichen |
| `selectsearch` | `selectsearch.php` | Suche nach eigenen Auswahlfeldern in Beiträgen: Einträge in der Maske, Treffer bei einem und mehreren Werten, ausschließen, leer, Auswahl-Dialog mit zwei Containern |
| `thumbnails` | `thumbnails.php` | Vorschaubilder (`cbCreateThumbnail()`, mit GD): Maße, Ausschnitt und Fokuspunkt, Formate, Hintergrund, Wasserzeichen, Ablage des bisherigen Bilds, Abbruch beim Speichern, defekte Bilder, mit `thumbnails.txt` verglichen |
| `validatepost` | `validatepost.php` | Prüfung eines ganzen Beitrags (`cbValidatePost()`): Auswahl der Felder, Absätze, Passwörter, Dateien, Regeln je Modus und Sichtbarkeit, Datenbankfehler, mit `validatepost.txt` verglichen |
| `postsave` | `postsave.php` | Was `cbPostSave()` in `posts`, `content` und `relation` schreibt: neue und vorhandene Beiträge, Absätze, Adressen, Verschachtelung, Cache, Regeln, jede Abfrage scheitert einmal, mit `postsave.txt` verglichen |
| `uploads` | `uploads.php` | Dateien und Bilder beim Speichern: neue Datei, Umbenennen, neuer Pfad, Fokuspunkt, Vorschaubilder, PDF, Löschen, fehlende Dateien, mit `uploads.txt` verglichen |
| `buildtable` | `buildtable.php` | Übersichts-Tabellen (`cbBuildTable()`): leere Liste, Sortierung im Kopf, Ebenen, Auswahl-Dialog, jede Art von Spalte, mit `buildtable.txt` verglichen |
| `tokenizer` | `tokenizer.php` | Code einfärben (`cbTokenizer()`): Farben, Leerzeichen, Links zu eingebetteten Templates, Rechte, mit `tokenizer.txt` verglichen |
| `postcontent` | `postcontent.php` | Gespeicherte Inhalte eines Beitrags (`cbContentContainerContent()`): Feldtypen, Verknüpfungen, zusätzliche Felder, Ersteller und Änderer, Absätze, Datenbankfehler, mit `postcontent.txt` verglichen |
| `postoverview` | `postoverview.php` | Übersicht der Beiträge und Medien (`cbContentOverview()`): Baum, aufgeklappte Beiträge, Seiten, Sortierung, Filter, Papierkorb, jedes Suchfeld mit jedem Vergleich, Datenbankfehler, mit `postoverview.txt` verglichen |
| `overviewcolumns` | `overviewcolumns.php` | Spalten der Übersicht von Beiträgen und Medien: verfügbare Felder, Auswahl von Benutzer und Container, Anzeige der Werte, Speichern, gelöschte Felder, Datenbankfehler, mit `overviewcolumns.txt` verglichen |
| `searchpages` | `searchpages.php` | HTML und Weiterleitungen der globalen Suche im Kopf und der Allgemeinen Suche je Bereich (Treffer, Filter, Sortierung, Blättern, Auswahl der Container, Direktsprung, Rechte), mit `searchpages.txt` verglichen |
| `dashboard` | `dashboard.php` | Dashboard: zuletzt bearbeitet, anstehende Termine, Freigaben, Arbeitskopien und wer was davon sieht |
| `dashboardpages` | `dashboardpages.php` | HTML des Dashboards für verschiedene Personen (Termine, Anfragen, Entscheidungen, Arbeitskopien), mit `dashboardpages.txt` verglichen |
| `ajaxpages` | `ajaxpages.php` | Kleine Aufrufe des JavaScripts (`ajax/ajax.php`: Tabs, Navigation, Aufklappen, neue Absätze, Felder einer Relation) für verschiedene Personen, mit `ajaxpages.txt` verglichen |
| `loginpages` | `loginpages.php` | Anmelden (wer darf, welcher Mandant öffnet sich, Sperre nach Fehlversuchen), Abmelden, Passwort-Link, Einladung und Bestätigung einer neuen E-Mail-Adresse samt ihren Folgen, mit `loginpages.txt` verglichen. Den Code der Zwei-Faktor-Anmeldung prüft `twofactor` |
| `signedin` | `signedin.php` | Prüfung der Anmeldung bei jedem Aufruf (`cbStatus.php`): Rechte, Mandanten, Sprache und Zeitformat einer Seite, Verlust des Zugangs, anderer Browser, gewünschte Seite merken, Pflicht zur Zwei-Faktor-Anmeldung, Datenbankfehler, mit `signedin.txt` verglichen |
| `uploadlimit` | `uploadlimit.php` | Formulare, die größer sind, als der Server erlaubt (`post_max_size`, `max_input_vars`): Meldung, nichts gespeichert, Angaben für die Prüfung im Browser |
| `coordinates` | `coordinates.php` | Koordinaten in Formular, API und Anzeige mit allen Stellen, kleine Verschiebungen als Änderung, Umstellung der Altdaten (Migration 018) |
| `limits` | `limits.php` | Grenzwerte der Zahlenfelder genau speichern, anzeigen und beim Beitrag prüfen, Umstellung der Altdaten (Migration 019) |
| `nojs` | `nojs.php` | Kein JavaScript in PHP-Dateien, dazu die Kopfzeile Content-Security-Policy |
| `clickpages` | `clickpages.php` | Rund 170 Seiten des Backends in einem echten Browser: Status 200, keine Umleitung, kein JavaScript-Fehler, keine fehlende Datei. Jeder JavaScript-Block der PHP-Dateien und jede Vorlage aus `admin/tpl` muss mindestens einmal benutzt werden. `pageaudit.js` prüft jede Seite am Desktop und in Handybreite: Jedes Bedienelement hat einen Namen, der Fokus ist sichtbar, Text hat genug Kontrast (4,5 zu 1, ausgenommen die festgelegten Farben von Kennzeichnungen, Knöpfen und Hinweisen), keine ID kommt doppelt vor. Außerdem läuft keine Seite in Handybreite oder bei 1024 Pixeln seitlich über. Dazu einige Klicks: speichern, Absatz und Regel hinzufügen, QR-Code, Fenster für Vorschaubilder |
| `clicksettings` | `clicksettings.php` | Bedienung der Einstellungsseiten im echten Browser: Auswahllisten, die Felder ein- und ausblenden, Icon-Auswahl, Freigabe-Stufen, Spalten, Tastenkürzel, Code-Editor, Dialog zum Verknüpfen, Rückfragen, Passwort-Kriterien |
| `clickfields` | `clickfields.php` | Bedienung der Felder der Bearbeiten-Maske im echten Browser, auch in einem neuen Absatz: Karte, Zeichenzähler, Vorschau der Suche, Editoren, Aktion, Hilfetext, Verknüpfungen, Fokuspunkt, Absätze sortieren |
| `clickgeneral` | `clickgeneral.php` | Bedienung im echten Browser, was auf vielen Seiten vorkommt: Menüs, Navigation, aufklappbare Zeilen, Fenster, Tabs, Suchmasken, Feld-Einstellungen, Rechte einer Rolle, Regeln, Eingabemasken, Absätze, Dateien samt PDF-Vorschau, Auswahl der Änderungen, Struktur |
| `clickkeyboard` | `clickkeyboard.php` | Bedienung im echten Browser nur mit der Tastatur: Tabs mit den Pfeiltasten, Fenster halten den Fokus und geben ihn zurück, Menüs, Aufklappen, Rückfrage beim Verlassen. Dazu, was Screenreader erfahren: Rollen, Zustände, Überschrift des Fensters |
| `clickmobile` | `clickmobile.php` | Backend in Handybreite im echten Browser: Kopfzeile, Menüknopf, Navigation, Suche, Escape, Drehen, Anmeldung |
| `clickparts` | `clickparts.php` | Bedienung der Bausteine aus `admin/js/cb` im echten Browser: „Alle auswählen“ in jeder Maske, auch in einem gerade hinzugefügten Absatz, und was danach gespeichert ist |
| `clickclients` | `clickclients.php` | Mehrere Mandanten im echten Browser: Formulare speichern dort, wo sie geöffnet wurden, auch nach einem Wechsel in einem anderen Tab, Hinweis in den übrigen Tabs, Links zu Einträgen anderer Mandanten, keine Weiterleitung auf fremde Websites |
| `containerread` | `containerread.php` | Einstellungen eines Containers, wie Beiträge und API sie bekommen: Vorgaben, gelöschte Templates und Workflows, andere Mandanten, Fehler, mit `containerread.txt` verglichen |
| `actioncall` | `actioncall.php` | Feldtyp „Aktion“: was der fremde Dienst bekommt, Antworten, Fehler, Werte je Feldtyp, Bedingungen und Position, mit `actioncall.txt` verglichen |
| `systempages` | `systempages.php` | Startseite der Einstellungen, Wechsel des Mandanten, Datenbank-Update mit eigenen Migrationen (auch mit Fehler), Private Key abholen und der Feldtyp „Aktion“ samt fremdem Dienst, mit `systempages.txt` verglichen |
| `twofactor` | `twofactor.php` | Zwei-Faktor-Anmeldung: Codes, Notfall-Codes, Sperre, Profil, Zurücksetzen, Pflicht, Anmeldung vor dem Datenbank-Update |
| `repair` | `repair.php` | Verknüpfungen ohne doppelte Zeilen, Reparatur der Altdaten (Migrationen 014 und 015) |

## Strenger SQL-Modus

Alle Verbindungen der Tests laufen im strengen SQL-Modus (`T_SQLMODE` in `lib.php`), wie er bei MySQL und MariaDB üblich ist. XAMPP schaltet ihn aus: Ohne diese Einstellung fielen fehlende Pflichtangaben und unpassende Werte erst auf dem Server auf. Beispieldaten müssen deshalb zu den Spalten passen.

## Unter Linux

Der Workflow `.github/workflows/linux.yml` führt alles auf GitHub aus, gestartet wird er dort von Hand (Actions > Linux > Run workflow):

- alle Tests mit MariaDB und den gewählten PHP-Versionen
- `install_web.php`: Paket bauen, unter Apache mit MySQL installieren, anmelden, Seiten öffnen, gesperrte Ordner prüfen

Wie viele Tests gleichzeitig laufen, legt die Umgebungsvariable `CUBE_TEST_PARALLEL` fest (Standard 20).

## Lasttest

    C:\xampp\php\php.exe _dev\tests\load.php [Anzahl]    ohne Angabe 100000 Beiträge, etwa eine Minute

Misst Übersicht, Sortieren, Suche, API und Listen der Website mit vielen Beiträgen in einer eigenen Testdatenbank. Über 3 Sekunden gilt als Fehler.
Er läuft nicht mit `run.php`, weil die Zeiten nur stimmen, wenn sonst nichts läuft. Braucht MariaDB (Tabelle `seq_1_to_…`).

## Gut zu wissen

- `site`, `versions`, `fields`, `unique`, `search`, `fieldsave`, `fieldpages`, `containersetup`, `users`, `userpages`, `superadmins`, `superadminpages`, `clients`, `clientpages`, `apis`, `apipages`, `profile`, `profilepages`, `securitypages`, `roles`, `rolepages`, `groups`, `grouppages`, `rulefolders`, `rulefolderpages`, `rules`, `rulepages`, `containers`, `containers-media`, `containerpages`, `templatefolders`, `templatefolderpages`, `templates`, `templatepages`, `workflows`, `workflowpages`, `approvals`, `approvalpages`, `toggle`, `shortcuts`, `content`, `postpages`, `relationpages`, `searchparts`, `searchpages`, `dashboard`, `dashboardpages`, `ajaxpages`, `loginpages`, `signedin`, `systempages`, `uploadlimit` und `twofactor` laufen in einer Kopie des CMS mit denselben Beispieldaten (`site_setup.php`).
- Voraussetzung ist eine laufende MariaDB. Zugang ist `root` ohne Passwort auf `127.0.0.1`, sonst die Umgebungsvariablen
  `CUBE_TEST_DB_HOST`, `CUBE_TEST_DB_USER` und `CUBE_TEST_DB_PASSWORD` setzen. Apache wird nicht gebraucht.
- Die echte Datenbank, `config.php` und `media/` werden nicht verwendet. Jeder Test legt eine Datenbank `cbtest_…` und einen
  gleichnamigen Ordner im temporären Verzeichnis an und löscht beides am Ende. Nach einem harten Abbruch (Strg+C) können sie
  übrig bleiben und dürfen gelöscht werden.
- Die Tabellen kommen aus `install/sql/schema.sql`. Nach einer Migration zuerst `_dev\build-schema.php` ausführen.
- Schlägt ein Test nach einer gewollten Änderung fehl, wird der Test angepasst. War die Änderung nicht gewollt, hat er einen
  Fehler gefunden.
- `contentedit.txt` wird nicht von Hand geändert. Nach einer gewollten Änderung an der Maske
  `C:\xampp\php\php.exe _dev\tests\contentedit.php neu` ausführen und mit `git diff` ansehen, ob sich nur das Gewollte
  geändert hat. Statt der Texte stehen dort deren Schlüssel, statt der Symbole deren Namen.
  Für `contentview.txt` gilt dasselbe mit `contentview.php neu` und für `searchfields.txt` und `searchresults.txt` mit `searchfields.php neu` und `searchresults.php neu` (Gemeinsames in `contentsetup.php`), für `thumbnails.txt` mit `thumbnails.php neu`, für `validatepost.txt` mit `validatepost.php neu`, für `postsave.txt` mit `postsave.php neu`, für `buildtable.txt` mit `buildtable.php neu`, für `tokenizer.txt` mit `tokenizer.php neu`, für `postcontent.txt` mit `postcontent.php neu`, für `postoverview.txt` mit `postoverview.php neu`, für `overviewcolumns.txt` mit `overviewcolumns.php neu`, für `signedin.txt` mit `signedin.php neu`, für `uploads.txt` mit `uploads.php neu`, für `actioncall.txt` mit `actioncall.php neu`, für `containerread.txt` mit `containerread.php neu`, für `website.txt` und `websitelists.txt` mit `website.php neu` und `websitelists.php neu` (Gemeinsames in `websitesetup.php`), für
  `validatefield.txt` mit `validatefield.php neu`, für `rolepages.txt` mit `rolepages.php neu`, für
  `grouppages.txt` mit `grouppages.php neu`, für `rulefolderpages.txt` mit `rulefolderpages.php neu`, für `rulepages.txt` mit `rulepages.php neu`,
  für `containerpages.txt` mit `containerpages.php neu`, für `templatefolderpages.txt` mit `templatefolderpages.php neu`, für `templatepages.txt` mit `templatepages.php neu`, für `workflowpages.txt` mit `workflowpages.php neu`,
  für `approvalpages.txt` mit `approvalpages.php neu`, für `userpages.txt` mit `userpages.php neu`, für
  `superadminpages.txt` mit `superadminpages.php neu`, für `clientpages.txt` mit `clientpages.php neu`, für `apipages.txt` mit `apipages.php neu`,
  für `profilepages.txt` mit `profilepages.php neu` und für `securitypages.txt` mit `securitypages.php neu` (Gemeinsames in `pages.php`). Dort stehen die
  deutschen Texte im HTML, auch eine geänderte Übersetzung, Navigation oder Kopfzeile lässt den Test also anschlagen.
- Die Tests `click…` brauchen Chrome oder Edge und starten ihn ohne Fenster mit einem leeren Profil im Testordner. Liegt der Browser
  woanders, den Pfad in die Umgebungsvariable `CUBE_TEST_BROWSER` schreiben. Ohne Browser werden sie ausgelassen, `run.php`
  zeigt das am Ende unter „Nicht geprüft“. Gesteuert werden sie von `browser.php`, dort steht auch, wie ein neuer Klick-Test
  aussieht. Fremde Server sind dabei gesperrt.
- Meldet `clickpages` eine neue Vorlage oder einen JavaScript-Block als nicht gelaufen, fehlt dort eine Seite in der Liste.
- Nicht geprüft werden Aussehen, Imagick und die Anmeldung an der API in den übrigen Tests (dort ersetzt, geprüft in `apis.php`).
