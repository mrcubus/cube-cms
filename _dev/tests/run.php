<?php

/* Alle Tests gleichzeitig ausführen */

// Aufruf: C:\xampp\php\php.exe _dev\tests\run.php [Name ...] [-v]
//   Name  nur diese Tests, z.B. "save" oder "site"
//   -v    auch bestandene Prüfungen anzeigen
// Rückgabewert: 0 = alles bestanden, 1 = Fehler

if( PHP_SAPI !== 'cli' ) {
    http_response_code(403);
    exit;
}

$tests = [
    'save'        => ['save.php', [], 'Speichern: alles oder nichts'],
    'save-strict' => ['save.php', ['strict'], 'Speichern im strengen SQL-Modus'],
    'autoload'    => ['autoload.php', [], 'Klassen aus admin/src laden'],
    'transaction' => ['transaction.php', [], 'Transaktion und Dateien'],
    'index'       => ['index.php', [], 'Index-Felder'],
    'cache'       => ['cache.php', [], 'Cache im Frontend'],
    'clienturl'   => ['clienturl.php', [], 'Adresse der Website eines Mandanten, cbClientUrl()'],
    'data'        => ['data.php', [], 'cbData und cbRaw im Frontend'],
    'preload'     => ['preload.php', [], 'Vorladen in Listen'],
    'options'     => ['options.php', [], 'Ausgabe-Optionen von cbData'],
    'website'     => ['website.php', [], 'Seitenaufruf der Website: Adresse, Template, Vorschau, Cache, Störungen'],
    'websitelists' => ['websitelists.php', [], 'Listen der Website: Suche, Sortierung, Schleife'],
    'site'        => ['site.php', [], 'Installation, Formulare, Freigaben, API'],
    'versions'    => ['versions.php', [], 'Versionsverlauf'],
    'fields'      => ['fields.php', [], 'Checkbox, Kommazahl, Passwort, Mehrfachauswahl, Datum'],
    'unique'      => ['unique.php', [], 'Felder, die einzigartig sein müssen'],
    'search'      => ['search.php', [], 'Suche in Benutzern, Rollen, Regeln, Templates'],
    'fieldsave'   => ['fieldsave.php', [], 'Einstellungen eines Feldes speichern'],
    'fieldpages'  => ['fieldpages.php', [], 'HTML und Weiterleitungen von Feldern, Struktur, Regel-Zuweisung und Thumbnails neu erzeugen'],
    'fieldlabels' => ['fieldlabels.php', [], 'Namen der festen Felder in der Sprache des Benutzers'],
    'installlang' => ['installlang.php', [], 'Sprachen des Installers'],
    'fieldtabs'   => ['fieldtabs.php', [], 'Reiter der Felder und ihre Vorlagen'],
    'containersetup' => ['containersetup.php', [], 'Container einrichten: Felder löschen, Struktur, Regel-Zuweisung, Thumbnails, Rechte'],
    'htmlfilter'  => ['htmlfilter.php', [], 'Filter für HTML aus dem Editor'],
    'contentedit' => ['contentedit.php', [], 'HTML der Bearbeiten-Maske je Feldtyp'],
    'contentview' => ['contentview.php', [], 'HTML der Lesen-Ansicht je Feldtyp'],
    'validatefield' => ['validatefield.php', [], 'Prüfung der Eingaben je Feldtyp'],
    'users'       => ['users.php', [], 'Benutzer: anlegen, einladen, bearbeiten, löschen, Rechte'],
    'userpages'   => ['userpages.php', [], 'HTML und Weiterleitungen der Benutzer-Seiten'],
    'superadmins' => ['superadmins.php', [], 'Superadmins: anlegen, einladen, bearbeiten, löschen, Rechte'],
    'superadminpages' => ['superadminpages.php', [], 'HTML und Weiterleitungen der Superadmin-Seiten'],
    'clients' => ['clients.php', [], 'Mandanten: anlegen, bearbeiten, löschen samt Benutzern und Dateien, Rechte'],
    'clientpages' => ['clientpages.php', [], 'HTML und Weiterleitungen der Mandanten-Seiten'],
    'api' => ['api.php', [], 'API: Listen blättern und filtern, Fehlermeldungen, Dateien'],
    'apis' => ['apis.php', [], 'API-Zugänge: anlegen, Schlüssel, Anmeldung an der API, bearbeiten, löschen, Rechte'],
    'apipages' => ['apipages.php', [], 'HTML und Weiterleitungen der API-Seiten'],
    'profile' => ['profile.php', [], 'Profil: eigene Angaben, neue E-Mail-Adresse, neues Passwort'],
    'profilepages' => ['profilepages.php', [], 'HTML und Weiterleitungen des Profils samt Zwei-Faktor-Anmeldung'],
    'securitypages' => ['securitypages.php', [], 'HTML und Weiterleitungen der Seite Sicherheit'],
    'roles'       => ['roles.php', [], 'Rollen und Rechte'],
    'access'      => ['access.php', [], 'Rechte: Klassen Rights und Access'],
    'liststate'   => ['liststate.php', [], 'Sortierung und Seite von Übersichten'],
    'rolepages'   => ['rolepages.php', [], 'HTML und Weiterleitungen der Rollen-Seiten'],
    'groups'      => ['groups.php', [], 'Gruppen: speichern, Baum, löschen, Rechte'],
    'grouppages'  => ['grouppages.php', [], 'HTML und Weiterleitungen der Gruppen-Seiten'],
    'rulefolders' => ['rulefolders.php', [], 'Regel-Ordner: speichern, Baum, löschen, Rechte'],
    'rulefolderpages' => ['rulefolderpages.php', [], 'HTML und Weiterleitungen der Regel-Ordner-Seiten'],
    'rules'       => ['rules.php', [], 'Regeln: speichern, verschieben, löschen, Rechte je Ordner'],
    'rulepages'   => ['rulepages.php', [], 'HTML und Weiterleitungen der Regel-Seiten'],
    'containers' => ['containers.php', ['content'], 'Beitragsarten: speichern, Standardfelder, Baum, löschen, Rechte'],
    'containers-media' => ['containers.php', ['media'], 'Medien-Ordner: speichern, Standardfelder, Baum, löschen, Rechte'],
    'containerpages' => ['containerpages.php', [], 'HTML und Weiterleitungen der Seiten für Beitragsarten und Medien-Ordner'],
    'templatefolders' => ['templatefolders.php', [], 'Template-Ordner: speichern, Baum, löschen, Rechte'],
    'templatefolderpages' => ['templatefolderpages.php', [], 'HTML und Weiterleitungen der Template-Ordner-Seiten'],
    'templates'   => ['templates.php', [], 'Templates und Abfragen: speichern, Dateien, Versionen, Cache, Rechte je Ordner'],
    'templatepages' => ['templatepages.php', [], 'HTML und Weiterleitungen der Template-Seiten'],
    'workflows'   => ['workflows.php', [], 'Workflows: speichern, Nutzung, löschen, Rechte'],
    'workflowpages' => ['workflowpages.php', [], 'HTML und Weiterleitungen der Workflow-Seiten'],
    'approvals'   => ['approvals.php', [], 'Freigabe-Prozesse: Stufen, Neustart, löschen, Rechte'],
    'approvalpages' => ['approvalpages.php', [], 'HTML und Weiterleitungen der Freigabe-Prozess-Seiten'],
    'toggle'      => ['toggle.php', [], 'Aufklappen in Übersichten nur mit Zugriff'],
    'shortcuts'   => ['shortcuts.php', [], 'Tastenkürzel Esc, E, N und Strg+S'],
    'content'     => ['content.php', [], 'Übersicht, Suche, Export, Papierkorb, Rechte'],
    'postpages'   => ['postpages.php', [], 'HTML und Weiterleitungen aller Seiten der Beiträge und Medien-Einträge'],
    'relationpages' => ['relationpages.php', [], 'HTML und Weiterleitungen des Auswahl-Dialogs für Links und Relationen'],
    'searchparts' => ['searchparts.php', [], 'Suchmaske: Zeilen und Felder nur mit Zugriff nachladen'],
    'searchfields' => ['searchfields.php', [], 'Durchsuchbare Felder je Bereich'],
    'searchresults' => ['searchresults.php', [], 'Suchergebnisse je Bereich, Feld und Vergleich'],
    'selectsearch' => ['selectsearch.php', [], 'Suche nach eigenen Auswahlfeldern'],
    'thumbnails' => ['thumbnails.php', [], 'Vorschaubilder: Maße, Ausschnitt, Wasserzeichen, Format und Ablage'],
    'validatepost' => ['validatepost.php', [], 'Prüfung eines ganzen Beitrags samt Regeln'],
    'postsave' => ['postsave.php', [], 'Gespeicherte Zeilen eines Beitrags'],
    'uploads' => ['uploads.php', [], 'Dateien und Bilder beim Speichern'],
    'buildtable' => ['buildtable.php', [], 'Übersichts-Tabellen: Kopf, Zeilen und Zellen'],
    'tokenizer' => ['tokenizer.php', [], 'Code einfärben und Templates verlinken'],
    'postcontent' => ['postcontent.php', [], 'Gespeicherte Inhalte eines Beitrags lesen'],
    'postoverview' => ['postoverview.php', [], 'Übersicht und Suche: Beiträge und Medien'],
    'overviewcolumns' => ['overviewcolumns.php', [], 'Spalten der Übersicht: Beiträge und Medien'],
    'searchpages' => ['searchpages.php', [], 'HTML und Weiterleitungen der globalen und der Allgemeinen Suche'],
    'dashboard'   => ['dashboard.php', [], 'Dashboard: Termine, Freigaben, Rechte'],
    'dashboardpages' => ['dashboardpages.php', [], 'HTML des Dashboards'],
    'ajaxpages' => ['ajaxpages.php', [], 'Kleine Aufrufe des JavaScripts (ajax.php)'],
    'loginpages' => ['loginpages.php', [], 'Anmeldung, Passwort-Link und Bestätigung der E-Mail-Adresse'],
    'signedin' => ['signedin.php', [], 'Prüfung der Anmeldung bei jedem Aufruf'],
    'uploadlimit' => ['uploadlimit.php', [], 'Formulare, die größer sind, als der Server erlaubt'],
    'coordinates' => ['coordinates.php', [], 'Koordinaten: genau speichern, Änderungen erkennen, Altdaten umstellen'],
    'limits' => ['limits.php', [], 'Grenzwerte der Zahlenfelder: genau speichern und prüfen, Altdaten umstellen'],
    'nojs' => ['nojs.php', [], 'Kein JavaScript in PHP-Dateien, Schutz im Browser'],
    'clickpages' => ['clickpages.php', [], 'Jede Seite im echten Browser: keine JavaScript-Fehler'],
    'clicksettings' => ['clicksettings.php', [], 'Bedienung im echten Browser: Einstellungsseiten, Tastenkürzel, Dialoge'],
    'clickfields' => ['clickfields.php', [], 'Bedienung im echten Browser: Felder der Bearbeiten-Maske'],
    'clickgeneral' => ['clickgeneral.php', [], 'Bedienung im echten Browser: Menüs, Tabs, Suche, Dateien, Struktur'],
    'clickmobile' => ['clickmobile.php', [], 'Backend in Handybreite: Kopfzeile, Menüknopf, Navigation'],
    'clickkeyboard' => ['clickkeyboard.php', [], 'Bedienung nur mit der Tastatur: Tabs, Fenster, Menüs, Zustände'],
    'clickparts' => ['clickparts.php', [], 'Bedienung im echten Browser: Alle auswählen'],
    'clickclients' => ['clickclients.php', [], 'Mehrere Mandanten: Formulare, Hinweis und Links bei gewechseltem Mandanten'],
    'containerread' => ['containerread.php', [], 'Einstellungen eines Containers, wie Beiträge und API sie bekommen'],
    'actioncall' => ['actioncall.php', [], 'Feldtyp "Aktion": Aufruf des fremden Dienstes und seine Antwort'],
    'systempages' => ['systempages.php', [], 'Einstellungen, Mandantenwechsel, Datenbank-Update, Private Key, Feldtyp "Aktion"'],
    'twofactor'   => ['twofactor.php', [], 'Zwei-Faktor-Anmeldung'],
    'repair'      => ['repair.php', [], 'Verknüpfungen und Reparatur der Altdaten'],
];

$arguments = array_slice($argv, 1);
$verbose = in_array('-v', $arguments, true);
$names = array_values(array_diff($arguments, ['-v']));

if( $unknown = array_diff($names, array_keys($tests)) ) {
    echo 'Unbekannter Test: '. implode(', ', $unknown) ."\nVorhanden: ". implode(', ', array_keys($tests)) ."\n";
    exit(1);
}
if( $names ) {
    $tests = array_intersect_key($tests, array_flip($names));
}

$parallel = max(1, (int)( getenv('CUBE_TEST_PARALLEL') ?: 20 ));
$start = microtime(true);
$failed = 0;
$checks = 0;
$skipped = [];
$running = [];

// Browser brauchen viel Rechenzeit. Bekommen sie zu wenig, sehen die Tests zu früh nach. Sie starten zuerst, weil sie am längsten laufen.
$browser = fn(string $name) => str_starts_with($name, 'click');
$browsers = max(2, intdiv($parallel, 3));
$waiting = array_filter($tests, $browser, ARRAY_FILTER_USE_KEY) + $tests;

while( $waiting || $running )
{
    // Alle auf einmal überlasten die Datenbank ("MySQL server has gone away"). Kleine Rechner schaffen weniger als 20
    while( $waiting && count($running) < $parallel ) {
        $full = count(array_filter(array_keys($running), $browser)) >= $browsers;
        $name = array_key_first($full ? array_filter($waiting, fn($name) => !$browser($name), ARRAY_FILTER_USE_KEY) : $waiting);
        if( $name === null ) {
            break;
        }
        [$file, $options, $label] = $waiting[$name];
        unset($waiting[$name]);

        $output = tmpfile();
        $process = proc_open([PHP_BINARY, __DIR__ .'/'. $file, ...$options], [['file', DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null', 'r'], $output, $output], $pipes);
        $running[$name] = [$process, $output, $label];
    }

    usleep(100000);

    foreach( $running as $name => [$process, $output, $label] )
    {
        $status = proc_get_status($process);
        if( $status['running'] ) {
            continue;
        }
        unset($running[$name]);

        rewind($output);
        $text = trim(stream_get_contents($output));
        $count = preg_match_all('/^OK /m', $text);
        $checks += $count;

        if( $status['exitcode'] === 0 && preg_match('/^== übersprungen: (.*)\z/m', $text, $m) ) {
            $skipped[] = $name;
            echo "FEHLT   $label ($name): $m[1]\n";
            continue;
        }

        // Ohne Schlusszeile ist der Test vorzeitig abgebrochen
        $success = $status['exitcode'] === 0 && str_ends_with($text, '== bestanden');
        if( !$success ) {
            $failed++;
        }

        echo ( $success ? 'OK      ' : 'FEHLER  ' ) . $label ." ($name, $count Prüfungen, ". round(microtime(true) - $start) ." s)\n";
        if( $verbose || !$success ) {
            echo '    '. str_replace("\n", "\n    ", $verbose ? $text : trim(preg_replace('/^OK .*\R?/m', '', $text))) ."\n";
        }
    }
}

if( $skipped ) {
    echo "\nNicht geprüft: ". implode(', ', $skipped) ."\n";
}
echo $failed ? "\n$failed von ". count($tests) ." Tests fehlgeschlagen\n" : "\nAlles bestanden: $checks Prüfungen in ". round(microtime(true) - $start) ." s\n";
exit( $failed ? 1 : 0 );
