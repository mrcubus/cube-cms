<?php

/* Felder ausgeben */

// Ablauf: Tabs, Reihen und Blöcke kommen aus function.cbContentLayout.php, je Feld der Rahmen mit Label und Änderungen
// (cbContentViewField). Den Inhalt liefert die Funktion des Feldtyps (function.cbContentView<Typ>.php). Neuer Feldtyp: Datei anlegen
// und in cbContentViewFunction() ergänzen, dazu in cbContentViewHasValue(), wann das Feld als leer gilt. Das HTML vergleicht
// _dev/tests/contentview.php Zeichen für Zeichen.

include_once(__DIR__ .'/function.cbContentLayout.php');
include_once(__DIR__ .'/function.cbContentViewLinks.php');
include_once(__DIR__ .'/function.cbContentViewUser.php');

function cbContentView(
    array $lang,         # Sprachdatei
    PDO $pdo,            # DB-Verbindung
    array $permission,   # Zugriffsrechte
    string $timeFormat,  # Zeitformat
    int $postId,         # Post-ID
    string $zone,        # Zone
    array $container,    # Container-Array
    array $structure,    # Struktur-Array
    array $fields,       # Felder-Array
    array $content,      # Inhalte-Array
    string $path,        # Pfad
    array $param,        # URL-Parameter
    array $changes = []  # Änderungen der Arbeitskopie (cbPostChanges)
): string
{
    // Umgebung für die Funktionen der Feldtypen. "content" sind alle Felder des Beitrags, "change" kommt je Feld dazu.
    $context = [
        'lang' => $lang,
        'pdo' => $pdo,
        'permission' => $permission,
        'timeFormat' => $timeFormat,
        'container' => $container,
        'content' => $content[$postId] ?? [],
        'path' => $path,
        'param' => $param
    ];

    $layout = cbContentLayout($structure, $postId, $path, $zone, $container['id']);
    $badges = [];

    // Anzahl geänderter Felder je Tab
    if( !empty($changes) )
    {
        include_once C_BACKEND_PATH .'function/function.cbPostChanges.php';

        foreach( $layout['tabs'] as $tabId => $tab )
        {
            $count = count( array_intersect( cbPostChangesFieldIds([ $layout['fieldsets'][$tabId] ?? [] ]), array_keys($changes) ) );

            if( $count > 0 ) {
                $badges[$tabId] = ' <em class="card-tab-changes" title="'. cbHtml($lang['checkout']['change']['badge']) .'">'. $count .'</em>';
            }
        }
    }

    $data = cbContentLayoutTabs($layout, $badges) .'                                <div class="card-body">'."\n";
    $data .= cbContentLayoutRows($layout, fn(int|string $fieldId) => cbContentViewField($context + ['change' => $changes[$fieldId] ?? null], $fieldId, $fields[$fieldId]));

    return $data ."                                </div><!--card-body-->\n";
}



/* Ein Feld mit Rahmen, Label und Kennzeichnung seiner Änderung */

function cbContentViewField(
    array $context,       # Umgebung, siehe cbContentView()
    int|string $fieldId,  # Feld-ID
    array $field          # Einstellungen des Feldes
): string
{
    ['lang' => $lang, 'change' => $change] = $context;

    // Überschrift
    if( $field['type'] == 'headline' )
    {
        return '                                        <div class="card-field">
                                            <div class="card-headline"><h2>'. cbHtml($field['label']) ."</h2></div>
                                        </div>\n";
    }

    // Statischer Text
    if( $field['type'] == 'note' )
    {
        if( is_null($field['comment']) || $field['hideEmpty'] == 1 ) {
            return '';
        }

        return '                                        <div class="card-field">
                                            <div class="card-static">'. strip_tags($field['comment'], '<a><b><strong><em><i><ul><ol><li><p>') ."</div>
                                        </div>\n";
    }

    $value = $context['content'][$fieldId] ?? [];

    // Leeres Feld ausblenden, wenn es so eingestellt ist. Geänderte Felder werden immer angezeigt.
    if( is_null($change) && !is_null($field['hideEmpty']) && !( $field['hideEmpty'] == 1 && cbContentViewHasValue($context, $field, $value) ) ) {
        return '';
    }

    $class = 'card-field'. ( $field['displayLabel'] == 'row' ? ' card-field-inline' : '' );
    $changeId = $badge = $take = '';

    if( !is_null($change) )
    {
        $class .= ' card-field-changed'. ( isset($change['excludedBy']) ? ' card-field-excluded' : '' );
        $badge = '<span class="card-change-badge">'. cbHtml($lang['checkout']['change']['badge']) .'</span>';

        // Sprungziel für die Zusammenfassung (nur Felder des Beitrags, nicht der Absätze)
        if( !str_contains($context['path'], '[') ) {
            $changeId = ' id="change-'. (int)$fieldId .'"';
        }

        // Häkchen: Änderung beim Einchecken bzw. Zustimmen übernehmen (Formulare in contentApproval.php)
        if( isset($change['take']) ) {
            $take = '<input type="hidden" form="'. $change['takeForm'] .'" name="changeShown[]" value="'. (int)$fieldId .'"><label class="card-change-take"><input class="form-checkbox" type="checkbox" form="'. $change['takeForm'] .'" name="changeTake[]" value="'. (int)$fieldId .'" autocomplete="off"'. ( $change['take'] ? ' checked' : '' ) .'> '. cbHtml($lang['checkout']['change']['take']) .'</label>';
        }

        // Von einem Prüfer bereits abgewählt
        elseif( isset($change['excludedBy']) ) {
            $take = '<span class="card-change-excluded">'. cbHtml( sprintf( $lang['checkout']['change']['excludedBy'], ( $change['excludedBy'] !== '' ? $change['excludedBy'] : $lang['mdash'] ) ) ) .'</span>';
        }
    }

    return '                                        <div class="'. $class .'"'. $changeId .'>
                                            <div class="card-label"><span class="label">'. cbHtml($field['label']) .'</span>'. $badge . $take .'</div>
                                            <div class="card-content">'."\n". cbContentViewVersions($context, $fieldId, $field, $value) ."                                            </div>
                                        </div>\n";
}



/* Inhalt eines Feldes, bei einer Änderung die neue und die bisherige Fassung */

// Absätze werden einzeln verglichen und haben deshalb wie unveränderte Felder nur eine Fassung ($change ohne "new")
function cbContentViewVersions(
    array $context,
    int|string $fieldId,
    array $field,
    array $value
): string
{
    $function = cbContentViewFunction($field);

    if( is_null($function) ) {
        $render = fn() => '';
    } else {
        include_once(__DIR__ .'/function.'. $function .'.php');
        $render = $function(...);
    }

    if( !isset($context['change']['new']) ) {
        return $render($context, $fieldId, $field, $value);
    }

    $text = $context['lang']['checkout']['change'];
    $data = '';

    foreach( cbPostChangesVersions($field, $value, $context['change']['new']) as $version => $versionValue )
    {
        // Eigener Pfad, damit keine ID doppelt vorkommt
        $path = $context['path'] . ( $version == 'old' ? '_old' : '' );
        $html = $render(['path' => $path] + $context, $fieldId, $field, $versionValue);

        if( $version == 'inline' ) {
            $html = cbTextDiffHtml($html);
        }

        // Leeres Feld
        if( trim( strip_tags($html, '<img><span>') ) === '' ) {
            $html = '                                                <div class="card-plaintext"><p class="card-change-empty">'. cbHtml($text['empty']) ."</p></div>\n";
        }

        $data .= '                                                <div class="card-change card-change-'. $version .'">
                                                <span class="card-change-label">'. cbHtml($text[$version]) ."</span>\n". $html ."                                                </div>\n";
    }

    return $data;
}



/* Funktion eines Feldtyps, null = Feld ohne Ausgabe */

function cbContentViewFunction( array $field ): ?string
{
    return match( $field['type'] ) {
        'link', 'relation' => match( true ) {
            $field['mode'] == 'lookup' => 'cbContentViewLookup',
            $field['mode'] == 'select' => 'cbContentViewLinkSelect',
            in_array( $field['mode'], ['checkbox', 'radio'] ) => 'cbContentViewLinkList',
            $field['mode'] == 'embed' && $field['type'] == 'relation' => 'cbContentViewEmbed',
            default => null
        },
        'thumbnail', 'upload' => 'cbContentViewUpload',
        'checkbox', 'coordinates', 'date', 'float', 'index', 'integer', 'password', 'search', 'select', 'text' => 'cbContentView'. ucfirst($field['type']),
        default => null
    };
}



/* Hat das Feld einen Inhalt? Leere Felder lassen sich ausblenden (Einstellung "hideEmpty"). */

function cbContentViewHasValue(
    array $context,
    array $field,
    array $value
): bool
{
    $content = $value['content'] ?? null;

    return match( $field['type'] ) {
        'checkbox' => $content == 1,
        'coordinates' => trim($value['lat'] ?? '') != '' && trim($value['lng'] ?? '') != '',
        'date' => !empty($content),
        'float', 'index', 'integer', 'password', 'thumbnail', 'upload' => trim($content ?? '') != '',
        'link', 'relation' => is_array($content),
        'search' => isset($context['content'][$field['serpTitle']]['content']) || isset($context['content'][$field['serpDescription']]['content']),
        'select', 'text' => !is_null($content),
        default => false
    };
}

?>
