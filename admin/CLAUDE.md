# Cube CMS – Backend (`admin/`)

Eigenes CMS in reinem PHP 8 auf XAMPP (Apache 2.4, MariaDB 10.4). Kein Framework.
Mit dem Nutzer auf Deutsch kommunizieren. Vor Änderungen den bestehenden Code und seine Muster lesen,
keine Konventionen anderer CMS annehmen.

## Aufbau

- `admin/<bereich>.php` – Startdatei je Bereich (z. B. `template.php`, `fields.php`), sie startet nur den Controller aus `admin/src/`.
  Die URL `admin/<bereich>/` wird per `.htaccess` auf `<bereich>.php` umgeschrieben (deshalb keine Ordner mit gleichem Namen wie eine Datei).
- `admin/tpl/` – Ausgabe-Vorlagen, gerendert von `View\View`. Sie sehen nur, was der Controller übergibt.
  Was auf vielen Seiten gleich ist, liegt in `tpl/part/` und wird dort eingebunden, nie kopiert: `buttons` (samt `$script`), `errors`, `notices`, `history` (wer hat wann geändert).
  Welcher Reiter offen ist, sagt `View\OpenTab`: am Anfang der Vorlage anlegen, mit den Nummern der Reiter, die es dort wirklich gibt.
- `admin/function/function.<name>.php` – eine Funktion pro Datei, Name mit Präfix `cb`,
  eingebunden mit `include_once C_BACKEND_PATH .'function/function.<name>.php';` direkt vor der Nutzung.
- `admin/src/` – Klassen im Namespace `Cube\`, eine pro Datei, ohne `include` nutzbar: `Cube\Role\RoleRepository` liegt in
  `src/Role/RoleRepository.php` (Autoloader `src/autoload.php`, eingebunden in `ini.php` und in der `index.php` der Website; Groß-/Kleinschreibung muss stimmen).
  Kein Framework und keine neuen Fremdpakete, mindestens PHP 8.1 (also kein `readonly class`).
  `Cube\Access\Rights` listet alle Rechte und ihre Spalten in `role`, `Cube\Access\Access` beantwortet, was der Benutzer darf
  (Superadmin immer nein, seine Ausnahmen prüfen die Bereiche selbst). `cbHasAdminPermission()` fragt `Access`.
- **Aufbau der Bereiche (alle Seiten des Backends, Muster für neue: Rollen):** `admin/role.php` startet nur `Cube\App` mit dem `RoleController`. Der
  Controller enthält den Ablauf je Aktion und gibt eine `Http\Response` zurück (kein `header()`/`exit`), Formulare prüft `Http\Csrf`.
  Gemeinsames der Controller (Suche, Zurücksetzen, Reiter, Knöpfe, Adressen) steht in `Http\AreaController`, davon erben sie.
  SQL steht nur im `RoleRepository` (Mandant fest im Objekt, `run()`, `set()` und `transaction()` aus `Database\Repository`), Regeln in `RolePolicy`, Eingaben in `RoleForm`, Speichern in `RoleService`.
  `Overview\ListState` merkt Sortierung und Seite, `View\View` rendert die Vorlage aus `tpl/`. Gemeinsames gehört nicht in `Role/`.
  Für flache Listen ist `Workflow/` die einfachste Vorlage. Knöpfe und Fenster zeigt eine Seite nur, wenn die Aktion erlaubt ist.
  Bereiche mit Eltern-Einträgen erben von `Database\TreeRepository` und `Overview\TreeOverview` (`Group/`, `RuleFolder/`, `TemplateFolder/`, `Container/`), das Aufklappen
  braucht einen Eintrag in `Ajax\TreePart::SETTINGS`,
  Suchbedingungen baut überall `Overview\SearchCriteria` (nur aufgezählte Felder, neues Suchfeld also dort und in `cbSearchFields()` ergänzen).
  Bereiche ohne Suche setzen im Controller `SEARCHABLE = false` (`Approval/`).
  Befristungen („gültig von/bis“) prüft `Form\Period`. Bei Benutzern (`User/`) gehört jede Seite zu einer Gruppe: Sortierung und Suche
  stehen in `$_SESSION['user'][Gruppe]` (`store()`/`storeKey()`), Navigation und Adressen überschreibt der `UserController`.
  Ebenso gehört bei den Regeln (`Rule/`, Adresse `rule/`) jede Seite zu einem Ordner, die Ordner selbst stehen in `RuleFolder/` (Adresse `settingsRule/`).
  Den Code einer Regel liest und prüft für die Anzeige `Rule\RuleCode`.
  Genauso Templates und Abfragen (`Template/`, Adresse `template/`) mit ihren Ordnern (`TemplateFolder/`, Adresse `settingsTemplate/`). Beide stehen in
  der Tabelle `template` (`type` = `code` oder `query`) und teilen sich alle Klassen, nur die Vorlagen sind getrennt (`tpl/template*.php`, `tpl/query*.php`).
  Dateien von Templates liest, schreibt und löscht `Template\TemplateFiles`: schreiben als letzter Schritt der Transaktion, löschen
  erst nach ihr. Frühere Stände liegen samt Code in `template_version`, was dazugehört, steht in `Template::COLUMNS` und `saveVersion()`.
  Nach dem Code sucht `Template\CodeSearch`: Es ersetzt die Zeilen der Suche durch die IDs der Treffer, den Rest macht `Overview\SearchCriteria`.
  Beitragsarten und Medien-Ordner (`Container/`, Adressen `settingsContent/` und `settingsMedia/`) stehen in derselben Tabelle `content_container` und teilen sich
  alle Klassen und Vorlagen (`tpl/container*.php`). Was sie unterscheidet, hängt an `Container\ContainerType`; die Tabelle schränkt `scope()` auf die Art ein.
  Felder neuer Container stehen in `Container\DefaultFields`. `ContainerRepository::deleteFromTrash()` löscht alles, was an einem Container hängt:
  Neue Tabellen mit `containerId` und neue Listen mit Container-IDs dort ergänzen. Beiträge, API und Felder lesen Container
  weiterhin mit `cbContentContainerRead()`. Die Funktion liefert nur, was dort gebraucht wird; neue Angaben in der Abfrage und in `containerread.txt` ergänzen.
  Seiten, die einen Container einrichten (Adressen `fields/`, `structure/`, `rules/`, `rebuild/`), erben von `ContainerPage\ContainerPageController`:
  `enter()` lädt den Container und prüft das Recht (`Access::containerManage()`), danach gibt es `$this->container`. Navigation und Reiter stehen dort.
  Felder (`Field/`): `FieldService` prüft und speichert Gemeinsames, je Feldtyp gibt es `Field\Type\<Typ>Type` mit Vorgaben (`defaults()`), Prüfung und
  Spalten (`columns()`) und dem, was in derselben Transaktion folgt (`saved()`, z. B. Gegenstück, Wasserzeichen). Die Prüfungen selbst stehen in `FieldForm`,
  was zur Auswahl steht in `FieldChoices`. Neuer Feldtyp: Klasse anlegen und in `FieldType::TYPES` ergänzen.
  Welche Reiter ein Feldtyp hat, aus welchen Vorlagen sie bestehen und welcher offen ist, steht nur in `FieldTabs`. `tpl/fieldEdit.php` und `tpl/fieldView.php` sind der Rahmen,
  die Inhalte liegen als `<typ><Reiter>.php` in `tpl/fieldEdit/` und `tpl/fieldView/` (`general`, `validation` und `info` gelten für alle, `inputDisplay` für Text und Zahlen).
  Jede dieser Dateien enthält nur den Inhalt ihres Reiters, den Bereich öffnet und schließt der Rahmen.
  Neue Verweise auf Felder in
  `FieldRepository::delete()` ergänzen. `rules/` weist Regeln zu (`RuleAssignment/`), die Regeln selbst stehen in `Rule/` (Adresse `rule/`).
  Die Spalte `content_container_rules.order` ist Text: immer mit `+ 0` sortieren. `rebuild/` (`Thumbnail/`) erzeugt je Aufruf 10 Thumbnails.
  Beiträge und Medien-Einträge (`Post/`, Adressen `content/` und `media/`) teilen sich alle Klassen und die Vorlagen `tpl/content*.php`. `PostController` prüft,
  ob es Beitrag und Container gibt und der Benutzer sie sehen darf, und wählt die Seite: `PostListController` (Übersicht, Suche, Papierkorb, Spalten),
  `PostViewController` (lesen, löschen, wiederherstellen, exportieren, Auschecken und Freigabe), `PostFormController` (neu, bearbeiten),
  `PostVersionController` (Verknüpfungen, Versionen), `PostStartController` (ohne Container). Neue Aktionen dort eintragen. Alle erben von `PostPageController`.
  `Post` ist der geöffnete Beitrag, `PostArea` sein Container samt Feldern und Struktur (`view`/`edit`/`all`, Struktur `null` = keine), `PostPolicy` die Rechte.
  `Checkout` ist der gelesene Stand von Arbeitskopie und Freigabe, `CheckoutService` führt die Aktionen aus (sperrt den Beitrag, liest danach neu),
  `CheckoutPanel` bereitet die Hinweise der Lesen-Ansicht vor. Prüfen, Speichern und Anzeigen je Feldtyp bleiben in `admin/function` (`cbValidatePost()`,
  `cbPostSave()`, `cbContentView()`, ...), weil API, Frontend und `ajax/` sie mitnutzen; `PostService` und `PostVersions` rufen sie auf.
  Den Auswahl-Dialog für Links und Relationen (`Relation/`, Adresse `relation/`) öffnet die Maske eines Beitrags in einer Lightbox. `RelationController` lädt das Feld
  (`LookupField` mit den Ziel-Containern, die der Benutzer sehen darf), `RelationDialog` zeigt Übersicht und Suche. Jede Adresse dort braucht `field`, `hash` und `lightbox`
  (`url()`), Sortierung und Suche merkt sich jedes Feld getrennt. Suchen darf nur, wer es in allen gezeigten Containern darf. Seiten ohne Kopf und Navigation: `View::dialog()`.
  Zeilen und Eingabefelder der Suchmasken lädt das JavaScript über `ajax/search*.php` nach (`Search/`). `Search\SearchTarget` prüft dort dasselbe Recht wie die
  Suchseite: Neue Bereiche mit Suche in seiner Liste ergänzen, sonst antwortet der Aufruf mit 403.
  Globale Suche (`GlobalSearch/`): Je Bereich gibt es eine Klasse (`PostSearch`, `TemplateSearch`, `RuleSearch`, `UserSearch`), die von `AreaSearch` erbt. Sie bedient das
  Suchfeld im Kopf (`SearchController`, Adresse `search/`) und die Allgemeine Suche des Bereichs (`AreaSearchPage`, `?action=searchGlobal`, in den Controllern über
  `AreaController::searchGlobal()`). Was gefunden wird, steht für beide in `where()`. Neuer Bereich: Klasse anlegen, in `AreaSearch::AREAS` und `create()` ergänzen.
  Durchsucht werden nur sichtbare Container, die der Benutzer sehen darf (`containers()`, auch vom Dashboard genutzt). `PostJump` springt bei `#101` oder einer
  eingefügten Adresse der Website direkt zum Beitrag. Freien Text aus der Adresse, den `ini.php` nicht prüft, liest `Request::query()`.
  Dashboard (`Dashboard/`): `ApprovalInbox` liest Freigabe-Anfragen und Arbeitskopien, `PostDates` zuletzt bearbeitete Beiträge und Termine. Beide erben von `PostList`,
  dort steht in `visible()`, was erscheinen darf: nur Beiträge, deren Seite der Benutzer auch öffnen darf. Neue Karte: Liste im `DashboardController` ergänzen und in
  `tpl/dashboard*.php` ausgeben. Wer entscheiden darf, sagt weiterhin `cbApprovalState()`.
  Kleine Aufrufe des JavaScripts (`Ajax/`, Adresse `ajax/ajax.php`): `AjaxController` wählt nach `action`. `UiState` merkt Tabs, Navigation und Aufgeklapptes in der
  Session, nur unter den dort aufgezählten Bereichen (neue Seite mit Tabs: `TAB_AREAS`). `TreePart` klappt Übersichten auf, `EmbedPart` liefert einen neuen
  Absatz, `SubfieldPart` die Felder zum Ziel einer Relation. Antworten: 400 = Angaben fehlen, 403 = kein Zugriff, beides ohne Inhalt. Neue Aktion: Klasse anlegen, im Controller eintragen.
  Anmeldung (`Login/`): `index.php`, `password.php` und `emailConfirm.php` binden `cbStatus.php` nicht ein, `App` hat dort weder Rechte noch Sprache.
  Ihre Controller erben von `SignedOutPage` (Sprache, Seite ohne Navigation), die Seiten hinter einem Link aus einer E-Mail von `LinkPage`. Formulare schützt
  `FormToken` statt `Http\Csrf`. Links löst `LinkRepository` ein, je Aufruf in einer Transaktion: zuerst den Link löschen, er gilt nur einmal.
  Feldtyp „Aktion“ (`Ajax\FieldActionController`, Adresse `ajax/fieldAction.php`): antwortet mit `Http\Response::json()`, der Rest liegt in `FieldAction/`:
  `ActionRunner` steuert den Ablauf, `ServiceCall` ruft den fremden Dienst auf, `ServiceAnswer` liest seine Antwort, `ActionValue` prüft und wandelt die Werte je
  Feldtyp. Mandantenwechsel (`Login\ClientSwitchController`, Adresse `changeClient/`).
  Jeder Aufruf: `cbStatus.php` fragt `Login\SessionGuard`, ob jemand angemeldet ist und noch Zugang hat, und stellt `$permission`, `$lang` und `$timeFormat` bereit.
  Wer sich anmelden darf, steht nur in `LoginRepository::usable()`: gilt für Anmeldung, Mandantenwechsel und jeden Aufruf. Session und Cookies ändert nur `LoginSession`.
  Mehrere Mandanten in mehreren Tabs: `js/page/client.js` gibt jedem Formular (POST) den Mandanten seiner Seite mit (`openClient`), `SessionGuard` wechselt vor dem
  Speichern dorthin zurück. AJAX-Aufrufe, die etwas ändern, nehmen `openClient()` mit. Links zu Einträgen anderer Mandanten fängt `Client\ClientLink` ab (aus `App::run()`),
  neue Bereiche mit `id` oder `container` in der Adresse dort ergänzen.
  Datenbank-Update (`Update\UpdateController`): läuft ohne `cbStatus.php` und darf nichts lesen, was erst eine ausstehende Migration anlegt.
  Startseite der Einstellungen (`Settings/`): Punkte und Zugriff kommen aus `View\SettingsNav`, neuen Bereich dort ergänzen.
  Die Navigation links baut `ContainerPage\ContainerNav`. Dateien zum Herunterladen liefert `Http\Response::download()`.
  Wer hat etwas wann geändert? Das liefert `historyOf()` aus `Database\Repository`.
  Superadmins (`Superadmin/`) nutzen Maske und Konto der Benutzer mit: `User\UserForm`, `User\User`, `User\AccountRepository` (Tabelle `user`).
  Mandanten (`Client/`): `ClientRepository::deleteFinal()` löscht, was die Datenbank beim Löschen eines Mandanten nicht selbst mitlöscht,
  danach entfernt `ClientFiles` seine Ordner. Protokoll, Domain und Port sind freiwillig; die Adresse der Website baut daraus nur `ClientUrl`
  (für `cbClientUrl()` und die Suchmaschinen-Vorschau), ohne Domain gilt `C_FRONTEND_URL`. Ändert sich die Adresse, leert `ClientService` den Cache des Mandanten. Neue Tabellen mit `clientId` per `ON DELETE CASCADE` anbinden oder dort ergänzen.
  API-Zugänge (`Api/`, Adresse `apis/`): Den Private Key erzeugt `KeyPair`, er steht nie in der Datenbank. Bis zum einmaligen Download
  (`KeyDownloadController`) hält ihn `PendingKey` in der Session. Die Anmeldung an der API prüft weiterhin `admin/api/v2/auth.php`.
  Profil (`Profile/`): Maske und Konto kommen auch hier aus `User/`, gespeichert wird immer das Konto der aktuellen Anmeldung. `Profile\TwoFactor`
  richtet die Zwei-Faktor-Anmeldung ein, der Schlüssel steht bis zur Bestätigung verschlüsselt in der Session.
  Sicherheit (`Security/`): Stufe der Pflicht und Konten ohne Zwei-Faktor-Anmeldung. Beide Bereiche haben weder Suche noch Papierkorb.
  Was die Anmeldung mitnutzt (Mails, Sperre des Kontos, Passwort-Regeln, Zwei-Faktor), bleibt in `admin/function` und wird über
  `User\UserAccounts` oder `Profile\TwoFactor` aufgerufen.
- `admin/include/config.php` – Konstanten (`C_DBNAME`, `C_DBUSER`, `C_DBPASSWORD`, `C_DBHOST`, `C_TABLEPREFIX`,
  `C_BACKEND_PATH`, `C_BACKEND_URL`, `C_RULE_PATH`, `C_TEMPLATE_PATH`).
- `admin/api/v2/` – API; `api_bootstrap.php` definiert `C_API_REQUEST = true`. Container dort nur mit `apiContainer()` lesen: Im Papierkorb gelten sie als nicht vorhanden.
  Listen (blättern, sortieren, filtern) baut `Api\PostQuery`, erlaubt sind nur im Lesen-Modus sichtbare Felder. Dateien nimmt `Api\UploadedFiles` an und bringt sie in die Form der Maske.
  Fehler immer mit `respondError()`: Meldung englisch, dazu ein fester `code` (`API_ERROR_CODES`). Ungültige Angaben in der Adresse werfen einen `Api\RequestError` (400).
- Außerhalb von `admin/`: Frontend, `rules/` und `templates/` (je Mandant ein Unterordner mit `*.cube`-Dateien),
  Medien, DB-Dump `cube_*.sql`.
- **Website (`index.php` im Hauptordner, Klassen in `src/Website/`):** `PageRequest` liest die Adresse, `Website` verbindet mit der Datenbank, `PageFinder` wählt
  Beitrag und Template (SQL in `PageRepository`), `PageOutput` kümmert sich um Cache und Kopfzeilen. Geht etwas nicht, werfen sie einen `PageError` mit der
  fertigen Antwort (404, 503). Das Template der Seite bindet nur `index.php` ein: Es sieht die Variablen dort, also nicht umbenennen oder entfernen.
- **Stand der Ausgabe:** Aktueller Beitrag, `$tempvar`, laufende Liste usw. stehen in `Website\RenderState`, Funktionen holen ihn mit `cbState()` und nutzen kein `global`.
  Werte nur für einen Teil der Ausgabe setzt `with()`, danach gelten wieder die alten. Templates sehen sie unter den gewohnten Namen (`$postId_TEMP`, `$listval`, ...):
  Referenzen in `index.php`, `Template\TemplateOutput::detail()` und `Template\LoopTemplate`. Datenbankzugriffe für einen Teil der Seite laufen in `attempt()`:
  Bei einem Fehler fehlt nur dieser Teil, und die Seite wird nicht gecacht.
- **Funktionen der Templates:** `cbData()`, `cbList()`, `cbRaw()` und `cbTemplate()` rufen nur die Klassen in `Website\Output` auf (`cbOutput()`, eine je Seitenaufruf).
  Felder (`Website/Field/`): `FieldReader` wertet `field` aus, SQL steht in `FieldRepository`, `FieldFormat` und `FileFormat` bereiten den Wert auf (neue Angaben dort).
  Templates (`Website/Template/`): `TemplateOutput` wählt Template, Liste und Cache, `LoopTemplate` zerlegt ein Listen-Template, `LoopOutput` gibt es für jeden Beitrag aus.
- **Listen der Website:** `Website\ListRepository` sucht die Beiträge für `cbTemplate()` mit Abfrage, `Website\ListSearch` macht aus `sv` die Bedingungen (auch für `cbData()`),
  neue Vergleiche dort in `OPERATORS` ergänzen. Was auf der Website erscheinen darf, steht nur in `Website\PostVisibility::sql()`, einzelne Beiträge prüft `isVisible()`.
  `created` und `changed` haben in `content` nur leere Zeilen, ihre Werte stehen in `posts`: Lesen, Suchen und Sortieren auf der Website immer über `Website\PostColumn`.
  Zahlenfelder (`integer`, `float`) stehen als Text in `content`: Sortieren und Vergleichen auf der Website immer über `Website\NumberColumn`, sonst steht 10 vor 9.
- **Cache der Website (`src/Cache/`):** `OutputCache` sucht, zeichnet auf, speichert und gibt aus, für ganze Seiten (`PageOutput`) und für Teile mit eigener Cachezeit
  (`Template\PartCache`). `CacheKey` legt fest, welche Angaben eine eigene Datei ergeben, `CacheEntry` den Aufbau der Datei: Wer ihn ändert,
  ändert auch `FORMAT`. Kopfzeilen und `$tempvar` des Templates werden mitgespeichert, und `$tempvar` vor der Ausgabe gehört bei Teilen zum Schlüssel. Nicht gespeichert wird eine Ausgabe mit eigenem Status, Weiterleitung oder Cookie und nach einem
  Datenbankfehler (`RenderState::$incomplete`). Backend und API leeren mit `CacheCleaner`, in einer Transaktion über `cbTransactionAfterCommit()`.
- `admin/frontend/` – Ausgabe-Funktionen für Templates, neue in `functions.php` eintragen. In Listen laden Felder, Sichtbarkeit und einfache Verknüpfungen (`autor:name`)
  50 Beiträge auf einmal (`Website\Preload`). Solche Abfragen ohne `ORDER BY`/`GROUP BY`, sortiert wird in PHP.
  Was eine Seite mehrmals braucht, wird für den Aufruf gemerkt (`FieldRepository`, `PostVisibility`, `TemplateRepository`). Neue Abfragen in Listen so bauen, dass
  sie nicht je Beitrag laufen; die Anzahl prüft `_dev/tests/preload.php`, die Ausgabe halten `website.php`, `websitelists.php` und `options.php` fest.

## Datenbank

- Tabellenpräfix `cube_` – in SQL immer `C_TABLEPREFIX` verwenden.
- PDO mit `PDO::ATTR_EMULATE_PREPARES => false`:
  - ein benannter Platzhalter darf nur **einmal** pro Statement vorkommen (sonst `SQLSTATE[HY093]`) –
    bei Mehrfachnutzung eigene Namen vergeben (`:currentUgcId`, `:currentUgcIdChild`);
  - benannte und `?`-Platzhalter nicht mischen;
  - `LIMIT`/`OFFSET` als `PDO::PARAM_INT` binden oder als `(int)` einsetzen.
- Fehler: `try/catch (PDOException $e)` mit `error_log('PDO error <datei> #NN: ' . $e->getMessage());`.
- Jede Abfrage auf Mandantendaten mit `clientId` einschränken.
- **Viele Beiträge (100.000 und mehr):** Listen immer in zwei Schritten lesen: `cbPostListFind()` sucht die IDs einer Seite und zählt, `cbPostListRows()` holt die Angaben dazu.
  Unterabfragen je Zeile (`EXISTS`, Zähler) nie in eine Abfrage schreiben, die danach sortiert, sie laufen sonst für jeden Beitrag. Inhalte von Feldern umgekehrt suchen:
  `p.id IN(SELECT postId FROM content ...)`, in `COALESCE(..., 0)`, damit die Datenbank nicht doch je Beitrag nachsieht. Nach Änderungen an solchen Abfragen
  `C:\xampp\php\php.exe _dev\tests\load.php` ausführen (etwa eine Minute, misst mit 100.000 Beiträgen, läuft nicht mit `run.php`).
  Eine eigene Zahlenspalte in `content` brachte beim Sortieren fast nichts (1,4 auf 1,2 s) und fehlt deshalb.
- Tabs, Reihen und Blöcke von Bearbeiten-Maske und Lesen-Ansicht: `function.cbContentLayout.php`.
- Bearbeiten-Maske: `cbContentEdit()` ruft je Feld `cbContentEditField()` auf (Rahmen, Label in `cbContentEditLabel()`), je Feldtyp liefert
  `function.cbContentEdit<Typ>.php` das Eingabefeld (Zuordnung in `cbContentEditFunction()`), Gemeinsames von Link und Relation in `function.cbContentEditLinks.php`.
- Lesen-Ansicht und Vergleich von Versionen: `cbContentView()` ruft je Feld `cbContentViewField()` auf, den Rahmen samt
  Kennzeichnung von Änderungen, je Feldtyp liefert `function.cbContentView<Typ>.php` den Inhalt (Zuordnung in `cbContentViewFunction()`). Wann ein Feld
  als leer gilt, steht in `cbContentViewHasValue()`. Gemeinsames von Link und Relation in `…Links`, Name von Ersteller und Änderer in `…User`.
- Suchmasken: `cbSearchFields()` liefert, wonach sich in einem Bereich suchen lässt, sortiert nach Beschriftung. Die Felder selbst stehen in `function.cbSearchFields<Gruppe>.php`
  (Zuordnung der Bereiche in `cbSearchFieldsFunction()`), Gemeinsames wie Ersteller und Änderer in `function.cbSearchFields.php`. Auswahlfelder brauchen `options`.
  SQL macht daraus überall `Overview\SearchCriteria` (Felder und Spalten nennt die Abfrage der Übersicht). Für Beiträge ordnet `Post\PostCriteria` jedem Feld seine Spalte in `posts`, `content` oder `relation` zu.
- Übersicht der Beiträge: `cbContentOverview()` liefert ohne Suche und Filter einen Baum (`function.cbContentOverviewTree.php`), sonst eine flache Liste mit Pfad (`…Search`).
  Bausteine wie Sichtbarkeit, geltender Status und Sortierung stehen in `function.cbPostListSql.php`, auch für globale Suche und Dashboard.
  Welche Spalten es gibt und welche angezeigt werden, steht in `Post\PostColumns` (gespeichert über `PostColumnRepository`), die Inhalte der Felder ergänzt `PostColumnValues`.
  Neuer Feldtyp als Spalte: `PostColumns::TYPES` und `PostColumnValues::format()`.
- Ganzer Beitrag: `cbValidatePost()` wählt die Felder aus und sammelt Werte und Meldungen, vorher wendet `cbValidatePostRules()` die Regeln an.
  Ausgeblendete und nur lesbare Felder stehen nur im Ergebnis, wenn eine Regel sie geändert hat. Nur dann speichert `cbPostSave()` sie.
- Eingaben prüfen: `cbValidateField()` ruft je Feldtyp `function.cbValidateField<Typ>.php` auf (Zuordnung in `cbValidateFieldFunction()`). Dateien prüft `Post\UploadValidator`.
  Zu große Formulare verwirft PHP ganz: Masken mit Dateien brauchen `UploadLimit::attributes()` im `<form>` (Prüfung in `js/cb/uploadForm.js` vor dem Absenden) und im
  Controller die Meldung `UploadLimit::lost()`, wenn `Request::isIncomplete()` zutrifft.
  Link und Relation stehen in `…Links`, Absätze in `…Embed`. Neu verknüpfen lässt sich nur, was der Benutzer sehen darf; vorhandene und
  von einer Regel gesetzte Verknüpfungen bleiben. Bei Arbeitskopien zählen die Rechte der Person, die ausgecheckt hat.
- Vorschaubilder: `cbCreateThumbnail()` enthält Ablauf und Ablage (gleicher Name = gleicher Pfad, sonst neues Verzeichnis und das alte Bild wird gelöscht).
  Arten: `scale` passt ein, `crop` schneidet zu, `fill` passt ein und füllt den Rest bis zu den eingestellten Maßen mit der Hintergrundfarbe.
  Maße und Ausschnitt berechnet `function.cbThumbnailSize.php`, das Wasserzeichen `function.cbThumbnailWatermark.php`, das Bild schreibt `function.cbThumbnailImage.php`
  mit Imagick oder, wenn es fehlt, mit GD. Lokal gibt es nur GD: Änderungen am Imagick-Teil auf einem Server mit Imagick prüfen.
- **JavaScript** gehört nicht in PHP-Dateien, `_dev/tests/nojs.php` meldet jeden Verstoß (`<script>`-Block, `onclick=…`, `javascript:…`). Ein Baustein ist eine Datei `js/cb/<name>.js` mit
  `export default function(element, options)`. Das Element bekommt ihn mit `cbPart('<name>', [Daten aus PHP])`, das schreibt die
  Attribute `data-cb` und `data-cb-options`. `js/cb/start.js` lädt und startet nur, was auf der Seite vorkommt.
  Tastenkürzel gibt es mit `cbShortcut()`, `cbShortcutSubmit()` und `cbShortcutSave()`.
  Wer HTML nachlädt und einfügt, ruft danach `cbStart(element)` auf (`import { cbStart } from 'cb/start'`).
  Was auf jeder Seite gilt (Menüs, Fenster, Tabs, Absätze, Rückfrage beim Verlassen), steht nach Themen in `js/page/`, geladen über `js/page/main.js`.
  Schmale Fenster (bis 900 px): Regeln stehen in `css/_mobile.scss`, `js/page/nav.js` zeigt mit dem Menüknopf Suche und Navigation anstelle der Seite (Klasse `nav-open` an `<html>`).
  Tabellen lassen sich dort seitlich schieben, die Seite selbst nie (`_dev/tests/clickpages.php` prüft jede Seite bei 390 und 1024 px).
  Mittlere Fenster (bis 1500 px) sehen aus wie breite, dort greifen nur Regeln gegen das Überlaufen.
  **Bedienbarkeit:** Was keine Adresse hat, ist ein `<button type="button">` (`cbButtons()` macht das ohne `url` von selbst), im CSS ohne eigene Gestaltung dank `:where()` in `_reset.scss`.
  Knöpfe nur mit Symbol und Felder ohne `<label>` brauchen ein `aria-label` (Texte in `$lang['aria']`), Aufklappbares ein `aria-expanded`, das das Skript mitführt.
  Fenster öffnet und schließt `js/page/dialog.js` (Rolle, Fokus hinein und zurück, Rest der Seite gesperrt), Tabs kennzeichnet `js/page/tabs.js`.
  Was sich ziehen lässt, bekommt mit `reorder()` aus `js/page/reorder.js` auch die Pfeiltasten (nur beim Einrichten der Struktur noch nicht). Text braucht mindestens 4,5 zu 1 Kontrast.
  Die vorhandenen Farben von Badges, Status, Knöpfen und Hinweisen bleiben, wie sie sind (Wunsch des Nutzers, Ausnahmen in `pageaudit.js`). `_dev/tests/pageaudit.js` meldet Verstöße auf jeder Seite, `clickkeyboard.php` prüft die Bedienung mit der Tastatur.
  `style.css` entsteht aus den `.scss`-Dateien, beide werden eingecheckt. Breite Fenster dürfen sich durch Regeln fürs Handy nicht ändern, geprüft in `_dev/tests/clickmobile.php`.
  Adressen mit Versionsnummer liefert `View\ImportMap`, neue Dateien brauchen dort keinen Eintrag. Bedienung im Browser testen: `_dev/tests/click*.php`.
  Der Browser sperrt alles andere: `Http\ContentSecurityPolicy` sendet, woher Skripte, Schriften, Bilder usw. kommen dürfen. Ein neuer fremder Server
  muss dort eingetragen werden, sonst lädt der Browser nichts von ihm (Meldung in der Konsole).
  Fremde Server gibt es nur noch für Kartenbilder. Schriften liegen in `css/fonts/` (`css/fonts.css`, Dateien von Google Fonts), Leaflet unverändert in `js/leaflet/`.
- CKEditor (`js/ckeditor5/`, eingerichtet in `js/cb/richText.js`) kommt unverändert aus dem npm-Paket `ckeditor5` (`dist/browser` und `dist/translations`, ohne `*.map`), `licenseKey: 'GPL'` ist Pflicht.
  Beim Aktualisieren prüfen, ob er vorhandene Texte beim Laden und Speichern unverändert lässt: Neue Versionen ergänzen gern Attribute und Klassen (z. B. `data-list-item-id`).
- Mehrschrittige Änderungen (Löschen mit Abhängigkeiten) in einer Transaktion; Dateien erst nach erfolgreichem Commit löschen.
  Gehören Dateien oder `cbPostSave` dazu: `cbTransaction()` verwenden (verschachtelbar), Dateien mit `cbFileBeforeWrite`/
  `cbFileMove`/`cbFileDeleteLater` ändern, Cache mit `cbTransactionAfterCommit` leeren. `cbPostSave` liefert bei Fehlern `false`.
- Aufbau von `cbPostSave()`: `…FieldIds` wählt die Felder, `cbPostSaveFields()` sammelt je Feldtyp (`…Simple`, `…Relation`, `…Embed`, Dateien über `Post\PostFile`),
  `…Post` schreibt die Post-Tabelle, `…Field` die Content- und Relation-Tabelle, `…Finish` Vererbung, leere Felder und Index.
  Einen Wert, der auch in der Post-Tabelle steht, unter `columns` zurückgeben. Den Container von Absätzen beim Prüfen und Speichern mit
  `cbContentContainerEmbed()` lesen (wirft bei Datenbankfehlern), die Felder einer Struktur mit `cbContentContainerFieldIds()`.
- Übersichts-Tabellen baut `cbBuildTable()`: Die Einstellungen der Spalten stehen im Kopf von `function.cbBuildTable.php`. Neuer Spaltentyp: Zweig in
  `cbBuildTableCell()`; Kennzeichnung (Status, Typ) je Bereich: `cbBuildTableCellBadge()`, Farben in `CB_TABLE_BADGES`. Danach
  `_dev/tests/buildtable.php` ergänzen. Den Hinweis für leere Listen liefert `cbBuildEmpty()`.
- Code (Templates, Regeln, Code-Felder) färbt `cbTokenizer()` ein: neue PHP-Bestandteile in `CB_TOKENIZER_COLORS` einer Farbe zuordnen. Welche
  Schlüssel auf andere Templates verlinken, steht in `cbTokenizerLinks()`. Danach `_dev/tests/tokenizer.php` ergänzen.
- Gespeicherte Inhalte liest `cbContentContainerContent()`, verknüpfte Beiträge `cbContentContainerTargets()`, Ersteller und Änderer `cbPostAuthors()`.
  Alle drei werfen bei Datenbankfehlern eine `PDOException`: abfangen und abbrechen (Seiten: `savedContent()` → `null` → 500), nie mit leeren
  Inhalten weiterarbeiten, sonst speichert die Maske oder die API leere Felder.
- Gleichzeitiges Bearbeiten: Das Formular schickt den Stand beim Öffnen mit (`cbPostState()`, Prüfsumme inkl. Absätzen und Verknüpfungen);
  `cbPostSaveIfUnchanged()` speichert nur, wenn er noch stimmt, sonst `cbPostConflictException`. Neue Spalten mit Inhalt in
  `posts`, `content` oder `relation` dort ergänzen. Nach Eingabefehlern den ursprünglichen Stand weitergeben, nie neu berechnen.
- Versionsverlauf: Wer einen vorhandenen Beitrag überschreibt, speichert über `cbPostVersionSave()` (sichert den bisherigen Stand in
  `post_version`, je nach Einstellung des Containers). Versionen sind unabhängig von `fields` lesbar, zugeordnet wird über die Feld-ID.
  Neue Feldtypen mit eigenem Inhalt in `cbPostVersionSnapshot()` ergänzen.
  Wiederherstellen (`function.cbPostVersionView.php`) lädt eine Version nur ins Bearbeiten-Formular (`action=edit&version=N`),
  gespeichert wird über den normalen Weg. Nicht Übernommenes listet `cbPostVersionLost()` bzw. `cbPostVersionRejected()`.
- `createdBy`/`changedBy` zeigen auf `user_group_client.id` (ugcId), **nicht** auf `user.id`.
- Viele Spalten wie `available`, `default`, `selectable` in `cube_template` sind JSON-Text.
- **Schemaänderungen:** als nummerierte Migration `admin/migrations/NNN_name.sql` mit `{PREFIX}` statt `cube_`
  anlegen, lokal einspielen, `cube_system.schemaVersion` mitsetzen, dann `C:\xampp\php\php.exe _dev\build-schema.php`
  ausführen (erzeugt `install/sql/schema.sql` für Neuinstallationen). Startdaten stehen in `install/sql/seed.sql`.
  Erste Zeile der Migration: `-- Migration NNN (Datum): Titel` – der Titel erscheint auf der Update-Seite.
  Pro Migration möglichst nur eine Strukturänderung (DDL wird sofort festgeschrieben, kein Rollback).
- **Update-Routine:** Liegt in `admin/migrations/` eine höhere Nummer als `cube_system.schemaVersion`
  (`cbMigrationPending()`), leitet `ini.php` alle Backend-Seiten außer Login (`index.php`) und `update.php` nach
  `admin/update/` um, die API antwortet mit 503, das Frontend zeigt eine Wartungsseite. Nur ein Superadmin kann dort
  `cbMigrationRun()` auslösen (Sperre per `GET_LOCK`, `schemaVersion` nach jeder Migration, Abbruch beim ersten Fehler).
  Lokal deshalb neue Migrationen sofort einspielen und `schemaVersion` setzen, sonst sperrt sich das eigene Backend.
- `admin/include/config.php` wird vom Installer aus `config.sample.php` erzeugt; neue Konstanten in beiden Dateien ergänzen
  (Platzhalter `'{{NAME}}'` und Wert in `ciConfigValues()` in `install/inc/functions.php`).
- **Installer** `install/`: eigenständig (kein `ini.php`), Funktionen mit Präfix `ci`. Gesperrt, sobald `config.php` oder
  `install/install.lock` existiert. Legt Superadmin (ohne Mandant) sowie ersten Mandanten mit Gruppe „Administratoren“
  und eigenem Admin-Konto an – Superadmins dürfen im Mandanten keine Struktur/Rollen/Workflows/APIs verwalten.
  Seine Texte stehen auf Deutsch im Code und laufen durch `ciText()`, Übersetzungen in `install/inc/lang/<Code>.php`. Neuen oder geänderten Text dort ergänzen.
  Testen nur in einer Kopie des Projekts ohne `config.php` (eigener Ordner unter `htdocs`, eigene Test-DB), nie hier.
- **Release-Paket:** `powershell -ExecutionPolicy Bypass -File _dev\build-release.ps1` → `_dev/release/cube-<Version>-<Datum>.zip`
  (Version aus `$cmsVersion` in `ini.php`). Erzeugt vorher `schema.sql` neu, schließt Entwicklungsdateien, Mandanten-Inhalte,
  `*.map` und `config.php` aus und bricht ab, wenn Pflicht-/Schutzdateien fehlen oder Werte aus `config.php` im Paket stehen.
  Neue Entwicklungsdateien in `$exclude` ergänzen. Das Skript ist UTF-8 **mit** BOM (sonst Umlaute kaputt in PowerShell 5.1).

## Konventionen

- **Papierkorb:** gelöscht = `deleted = 1`, aktiv = `deleted IS NULL`. Übersichten, Suche und Relationen zeigen nur
  aktive Einträge, der Papierkorb nur gelöschte. Wiederherstellen nur, wenn der Eltern-Eintrag aktiv ist.
- **Private Beiträge** (`workflow = 'private'`) sieht nur der Ersteller – siehe `cbBuildVisibilitySql()`;
  dieselbe Regel überall anwenden (Liste, Zähler, Reiter).
- **Formular-Hashes:** `cbFormHash($zone, $action, $id, $ugcId)` erzeugen, mit `cbFormHashValid(...)` prüfen;
  der Hash ist an Aktion und ID gebunden, die POST-`id` muss zur URL-`id` passen.
- **Anmeldung:** `Login\Authenticator` prüft nur die Zugangsdaten und wählt den Mandanten, `Login\LoginSession::open()` meldet an.
  Dazwischen fragt der `LoginController` bei eingeschalteter Zwei-Faktor-Anmeldung (Eintrag in `user_totp`) den Code ab; bis dahin steht
  nur ein Zwischenstand in der Session (`Login\PendingLogin`). `Login\LoginThrottle` zählt jeden Versuch vor der Prüfung und sperrt.
  Codes immer mit `cbTwoFactorCheck()` prüfen (zählt, sperrt, verbraucht den Code). Abgelehntes nie begründen und immer gleich lange prüfen.
- **Pflicht zur Zwei-Faktor-Anmeldung:** Stufe `none`/`admin`/`all` in `cube_system.twoFactorRequired` (fehlt = `none`), einstellbar unter
  `admin/security/`. `SessionGuard` leitet Betroffene ohne Einrichtung auf `profile/` um (`$permission['twoFactorSetup']`).
  Neue Backend-Seiten müssen deshalb `cbStatus.php` einbinden, außer sie sollen ohne Anmeldung erreichbar sein (`Login/`, `Update/`).
- **Ausgabe:** immer `cbHtml()` für Text in HTML; URLs mit `cbBuildQuery([...])`.
  HTML aus dem Editor (Felder mit `rte`) im Backend nur über `cbHtmlFilter()` ausgeben, erlaubte Tags und Attribute stehen in `CB_HTML_FILTER`.
  Kann der Editor künftig mehr, dort ergänzen. Gespeichert wird ungefiltert, auf der Website entscheidet das Template.
- **Tastenkürzel:** `cbShortcut($key, $url)` (z. B. `Escape`, `n`, `e`) und `cbShortcutSave('formSubmit')` für Strg+S
  aus `function.cbShortcut.php`. Bearbeiten-Formulare haben die ID `formSubmit`.
- **Regeln:** Zuweisung in `cube_content_container_rules` mit `mode` (`always`/`api`/`backend`) und
  `apply` (`always`/`visible`/`hidden`), ausgewertet über `cbRuleApplies()` in `cbValidatePostRules()`.
  Regeldateien werden nur von berechtigten Personen auf den Server geladen, nicht im Backend bearbeitet.
- `rules/` und `templates/` sind per `.htaccess` (Apache) und `web.config` (IIS) gegen direkten Abruf gesperrt.
  Diese Dateien beim Kopieren/Deployment mitnehmen (sie beginnen mit Punkt bzw. werden leicht übersehen).

## Sprachen

- Sprachdateien `admin/lang/<Code>/language.php` (Code im Format `de-DE`), wählbar über `cube_languages` (`status = 1`).
- Immer mit `cbLanguageLoad($code)` laden, nie direkt einbinden: lädt zuerst `en-GB` und legt die gewünschte Sprache
  darüber. Fehlt die Sprache (Datei oder DB-Eintrag) oder ein einzelner Text, gilt Englisch.
- Namen der festen Felder (`title`, `onlinedate`, ...) stehen in der Sprache in der Datenbank, in der der Container angelegt wurde. `Field\FieldLabel` übersetzt sie beim
  Lesen. Wer `label` aus der Tabelle `fields` ausgibt, liest `fieldname` mit und nimmt `FieldLabel::of()` oder `rows()`.
- Neue Sprache: Namen der festen Felder in `FieldLabel::DEFAULTS` ergänzen, Datei anlegen, Eintrag per Migration (`INSERT ... WHERE NOT EXISTS`), in `install/sql/seed.sql`
  und `ciLanguages()` in `install/inc/functions.php` ergänzen.

## Dateien

- PHP-Dateien: UTF-8 **ohne BOM**, Zeilenende **CRLF**.
- Kommentare im Code auf Deutsch.

## Testen

- Adresse, Datenbank und Testkonto der lokalen Installation stehen in `admin/CLAUDE.local.md` (nicht im Repository).
- Nach Änderungen: `php -l` auf jede geänderte Datei, dann im Browser prüfen (Seite ohne PHP-Warnungen).
- Nach Änderungen an Speichern (`cbPostSave`, `cbTransaction`, Dateien), Freigaben/Auschecken, API, Cache, Index-Feldern,
  Schema oder Installer zusätzlich `C:\xampp\php\php.exe _dev\tests\run.php` ausführen (etwa drei Minuten, eigene Test-DB, siehe
  `_dev/tests/LIESMICH.md`). Gewollte Verhaltensänderung: Test mit anpassen. Behobener Fehler an diesen Stellen: Prüfung ergänzen.
- E-Mails: Ist `C_MAIL_LOG` in `config.php` gesetzt, werden Mails nicht
  verschickt, sondern dort angehängt – Einladungs-/Bestätigungslinks für Tests daraus lesen. Auf dem Server leer lassen.
- Benutzer-Mails (Einladung, Passwort-Link, E-Mail-Bestätigung, Info) laufen über `cbUserMailSend()`, Tokens über
  `cube_user_token` (Typen `passwordReset`, `invite`, `emailConfirm`).
- Beim Testen von Formularen ohne echtes Speichern: `form.submit` **am Element** abfangen und `action` umlenken –
  manche Formulare (z. B. Beiträge) haben eine eigene `submit`-Funktion am Formular, der Prototyp allein reicht nicht.
- Testdaten nach dem Test entfernen; keine Daten des Nutzers ändern, ohne zu fragen.
- **Fremde Bibliotheken und fremder Code** nur mit einer Lizenz, die zur AGPL 3 passt (MIT, BSD, Apache 2.0, LGPL, „GPL 2 oder später“, GPL 3).
  Name, Version, Urheber und Lizenz kommen in `THIRD-PARTY-NOTICES.md`, Lizenztexte bei Bedarf nach `licenses/`.
