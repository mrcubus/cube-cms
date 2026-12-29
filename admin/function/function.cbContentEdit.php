<?php

/* Felder ausgeben */

// Ablauf: Tabs, Reihen und Blöcke kommen aus function.cbContentLayout.php, je Feld der Rahmen mit Label (cbContentEditField).
// Den Inhalt liefert die Funktion des Feldtyps (function.cbContentEdit<Typ>.php). Neuer Feldtyp: Datei anlegen und in
// cbContentEditFunction() ergänzen. Das HTML vergleicht _dev/tests/contentedit.php Zeichen für Zeichen.

include_once(__DIR__ .'/function.cbContentLayout.php');
include_once(__DIR__ .'/function.cbFieldHelpHtml.php');
include_once(__DIR__ .'/function.cbHelpLabel.php');

function cbContentEdit(
    array $lang,          # Sprachdatei
    PDO $pdo,             # DB-Verbindung
    array $permission,    # Zugriffsrechte
    string $timeFormat,   # Zeitformat
    string|null $postId,  # Post-ID
    string $zone,         # Zone
    array $container,     # Container-Array
    array $structure,     # Struktur-Array
    array $fields,        # Felder-Array
    array $content,       # Inhalte-Array
    string $path,         # Pfad
    array $param,         # URL-Parameter
    ?array $errors,       # Aufgetretene Fehler
    array $extraTab = []  # Zusätzlicher Tab am Ende, der kein Feld des Containers ist: ['name' => ..., 'html' => Felder]
): string
{
    $postId = $postId ?? '';

    // Umgebung für die Funktionen der Feldtypen, "hash" und "inputName" kommen je Feld dazu
    $context = [
        'lang' => $lang,
        'pdo' => $pdo,
        'permission' => $permission,
        'timeFormat' => $timeFormat,
        'postId' => $postId,
        'zone' => $zone,
        'container' => $container,
        'path' => $path,
        'param' => $param,
        'errors' => $errors,
        'postContent' => $content[$postId] ?? []  # Alle Felder des Beitrags
    ];

    // Der zusätzliche Tab hat keine Fieldsets, seine Felder werden am Ende ausgegeben
    if( !empty($extraTab) ) {
        $structure['tabs']['extraTab'] = $extraTab['name'];
        $structure['fieldsets']['extraTab'] = [];
    }

    $layout = cbContentLayout($structure, $postId, $path, $zone, $container['id']);

    $data = cbContentLayoutTabs($layout) .'                                <div class="card-body">'."\n";
    $data .= cbContentLayoutRows($layout, fn(int|string $fieldId) => cbContentEditField($context, $fieldId, $fields[$fieldId], $context['postContent'][$fieldId] ?? []));

    if( !empty($extraTab) ) {
        $tabId = array_key_last($layout['tabs']);
        $data .= '                                    <div class="card-fieldset _tab-'. $tabId . ( $tabId === $layout['active'] ? '' : ' x' ) .'">'."\n". $extraTab['html'] ."                                    </div>\n";
    }

    return $data ."                                </div><!--card-body-->\n";
}



/* Ein Feld mit Rahmen und Label */

function cbContentEditField(
    array $context,       # Umgebung, siehe cbContentEdit()
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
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
        return is_null($field['note']) ? '' : '                                        <div class="card-field">
                                            <div class="card-static">'. strip_tags($field['note'], '<a><b><strong><em><i><ul><ol><li><p>') ."</div>
                                        </div>\n";
    }

    // Der Index füllt sich beim Speichern von selbst
    if( $field['type'] == 'index' ) {
        return '';
    }

    $context['hash'] = substr(md5(serialize($context['path'] . $fieldId)), 0, 8);  # Für IDs im HTML
    $context['inputName'] = 'content'. ( !empty($context['path']) ? cbContentPath($context['path']) : '' ) .'['. $fieldId .']';  # Name des Eingabefeldes

    // Aktionen haben einen eigenen Rahmen
    if( $field['type'] == 'action' ) {
        include_once(__DIR__ .'/function.cbContentEditAction.php');
        return cbContentEditAction($context, $fieldId, $field, $value);
    }

    if( $field['type'] == 'upload' && !empty($context['errors']) ) {
        $value = cbContentEditStoredFile($context, $fieldId, $value);
    }

    $data = '                                        <div class="card-field'. ( $field['displayLabel'] == 'row' ? ' card-field-inline' : '' ) .'" data-field-id="'. $fieldId .'">
'. cbContentEditLabel($context, $field, $value) .'                                            <div class="card-content'. ( $field['type'] == 'relation' && $field['mode'] == 'embed' ? ' _'. $context['hash'] : '' ) .'">'."\n";

    $function = cbContentEditFunction($field);

    if( !is_null($function) ) {
        include_once(__DIR__ .'/function.'. $function .'.php');
        $data .= $function($context, $fieldId, $field, $value);
    }

    return $data ."                                            </div>
                                        </div>\n\n";
}



/* Label eines Feldes mit Hilfe und Hinweis */

function cbContentEditLabel(
    array $context,  # Umgebung, siehe cbContentEdit()
    array $field,    # Einstellungen des Feldes
    array $value     # Inhalt und Meldungen des Feldes
): string
{
    ['type' => $type, 'mode' => $mode] = $field;
    $class = 'card-label';

    if( isset($value['error']) && $value['error'] == 1 ) {
        $class .= ' error';
    }

    if( $field['notEmpty'] == 1 && in_array($type, ['coordinates', 'date', 'float', 'integer', 'link', 'password', 'relation', 'select', 'text', 'upload']) ) {
        $class .= ' required';
    }

    // Ohne ein einzelnes Eingabefeld gibt es nichts, worauf das Label zeigen könnte
    $hasInput = is_null($field['readonly']) && match( $type ) {
        'search'           => false,
        'upload'           => empty($value['content']),
        'select'           => $mode != 'checkbox',
        'link', 'relation' => !in_array($mode, ['embed', 'lookup']) && !( $mode == 'checkbox' && !is_null($field['selectAllOption']) ),
        default            => true
    };

    $label = $hasInput
        ? '<label for="_'. $context['hash'] . ( $type == 'coordinates' ? '-lat' : '' ) .'">'. cbHtml($field['label']) .'</label>'
        : '<span class="label">'. cbHtml($field['label']) .'</span>';

    return '                                            <div class="'. $class .'">'. cbHelpLabel($context['lang'], $label, (string)$field['label'], cbFieldHelpHtml($field['help'] ?? null)) . ( $hasInput && $field['note'] ? '<p>'. cbHtml($field['note']) .'</p>' : '' ) ."</div>\n";
}



/* Gespeicherte Datei eines Uploads nachlesen */

// Nach einem Fehler im Formular fehlt sie in den Eingaben, denn der Browser schickt nur neue Dateien mit
function cbContentEditStoredFile(
    array $context,       # Umgebung, siehe cbContentEdit()
    int|string $fieldId,  # Feld-ID
    array $value          # Inhalt und Meldungen des Feldes
): array
{
    try {
        $stmt = $context['pdo']->prepare("SELECT `content` FROM `". C_TABLEPREFIX ."content` WHERE `containerId` = :containerId AND `clientId` = :clientId AND `postId` = :postId AND `fieldId` = :fieldId LIMIT 1");
        $stmt->execute([
            ':containerId' => $context['container']['id'],
            ':clientId' => $context['permission']['clientId'],
            ':postId' => $context['postId'],
            ':fieldId' => $fieldId
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if( $row ) {
            $value['content'] = $row['content'];
        }

    } catch (PDOException $e) {
        error_log('PDO error cbContentEdit #01: '. $e->getMessage());
    }

    return $value;
}



/* Funktion eines Feldtyps, null = Feld ohne Eingabe */

function cbContentEditFunction( array $field ): ?string
{
    return match( $field['type'] ) {
        'link', 'relation' => match( true ) {
            $field['mode'] == 'lookup' => 'cbContentEditLookup',
            $field['mode'] == 'embed' && $field['type'] == 'relation' => 'cbContentEditEmbed',
            default => 'cbContentEditLinkList'
        },
        'checkbox', 'coordinates', 'date', 'float', 'integer', 'password', 'search', 'select', 'text', 'upload' => 'cbContentEdit'. ucfirst($field['type']),
        default => null
    };
}

?>