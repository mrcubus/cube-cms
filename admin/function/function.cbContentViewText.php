<?php

include_once(__DIR__ .'/function.cbHtmlFilter.php');

/* Lesen-Ansicht: Text */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewText(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    if( !isset($value['content']) ) {
        return '';
    }

    ['pdo' => $pdo, 'permission' => $permission] = $context;
    $text = $value['content'];

    // Quellcode farbig formatieren und Templates verlinken
    if( !is_null($field['code']) ) {
        return '                                                <div class="card-code-read">'. cbTokenizer($pdo, $permission, $text)['code'] ."</div>\n";
    }

    // Editor
    if( isset($field['rte']) ) {
        $html = cbHtmlFilter($text);
    }

    // Ersteller und Änderer
    elseif( in_array( $field['fieldname'], ['changedBy', 'createdBy'] ) )
    {
        $html = '';

        if( !empty($text['id']) ) {
            $deleted = ( $text['deleted'] == 1 || $text['groupDeleted'] == 1 );
            $html = '<p>'. ( $deleted ? '' : ' ' ) . cbContentViewUser($permission, $text, $deleted) .'</p>';
        }
    }

    else
    {
        $autolink = ( $field['autolink'] == 1 );

        if( $autolink ) {
            $text = cbAutolink(['text' => is_null($field['mask']) ? $text : cbApplyInputMask($text, $field['mask'])]);
        }

        $html = '<p>'. trim(str_replace("\n", '<br>', cbHtml($field['prefix'] .' '. $text .' '. $field['suffix'], $autolink))) ."</p>\n";
    }

    return '                                                <div class="card-plaintext">'."\n                                                    ". $html .'                                                </div>'."\n";
}

?>
