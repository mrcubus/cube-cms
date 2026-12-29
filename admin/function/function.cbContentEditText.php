<?php

include_once(__DIR__ .'/function.cbContentViewUser.php');
include_once(__DIR__ .'/function.cbHtmlFilter.php');

/* Bearbeiten-Maske: Text */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditText(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    $data = '';

    // Nur Lesezugriff
    if( !is_null($field['readonly']) ) {
        $data .= cbContentEditTextRead($context, $field, $value);
    }

    // Code-Editor
    elseif( !is_null($field['code']) ) {
        $data .= cbContentEditTextCode($context, $value);
    }

    // Ein- oder mehrzeiliges Textfeld
    else {
        $data .= cbContentEditTextInput($context, $field, $value);
    }

    return $data;
}



// Nur Lesezugriff
function cbContentEditTextRead(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    array $value     # Inhalt und Meldungen des Feldes
): string
{
    ['permission' => $permission] = $context;
    $data = '';

    if( isset($value['content']) )
    {
        $data .= '                                                <div class="card-plaintext">'."\n";

        // Feld mit RTE
        if( isset($field['rte']) && !is_null($field['rte']) )
        {
            $data .= '                                                    '. cbHtmlFilter($value['content'], $field['autolink'] == 1) ."\n";
        }

        // Feld ohne RTE
        else
        {
            // SONDERFALL: Felder für Ersteller und Änderer
            // enthalten die Daten als Array und müssen anders
            // zusammengebaut/angezeigt werden.
            if( in_array($field['fieldname'], ['changedBy', 'createdBy']))
            {
                if( !!isset($value['content']) && !empty($value['content']['id'] ) && $value['content']['id'] != 'trash' )
                {
                    $data .= '                                                <div class="card-plaintext">
                                                    <p>'. cbContentViewUser($permission, $value['content'], false) ."</p>
                                                </div>\n";
                }
            }

            // Alle anderen Text-Felder ohne RTE
            else {
                $data .= '                                                    <p>'. cbHtml( trim( $field['prefix'] .' '. ( $field['autolink'] == 1 ? cbAutolink(['text' => $value['content']]) : $value['content'] ) .' '. $field['suffix'] ) ) ."</p>\n";
            }
        }

        $data .= "                                                </div>\n";
    }

    return $data;
}



// Code-Editor
function cbContentEditTextCode(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $value     # Inhalt und Meldungen des Feldes
): string
{
    ['hash' => $hash, 'inputName' => $inputName] = $context;
    $data = '
                                                <div class="card-code-editor"'. cbPart('codeEditor') .'>
                                                    <div class="card-code-edit" id="editor_'. $hash .'"></div>
                                                    <textarea name="'. $inputName .'" id="_code_'. $hash .'" class="x" rows="25" cols="10">';

    if( isset($value['content']) ) {
        $data .= cbHtml( $value['content'] );
    }

    $data .= '</textarea>
                                                </div>'."\n";

    return $data;
}



// Ein- oder mehrzeiliges Textfeld
function cbContentEditTextInput(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    array $value     # Inhalt und Meldungen des Feldes
): string
{
    ['hash' => $hash, 'inputName' => $inputName] = $context;
    $data = '';

    if( ( !is_null($field['prefix']) || !is_null($field['suffix']) ) && $field['height'] == 1 )
    {
        $data .= '                                                <div class="card-content-group"';

        if( $field['width'] != 100 && $field['widthUnit'] != 'px' ) {
            $data .= ' style="width: '. cbHtml($field['width']) .'%"';
        }

        $data .= ">\n    ";
    }

    if( !is_null($field['prefix']) && $field['height'] == 1 ) {
        $data .= '                                                <label for="_'. $hash .'" class="card-content-group-prefix">'. $field['prefix'] .'</label>'."\n    ";
    }

    if( $field['height'] == 1 )
    {
        $data .= '                                                <input class="form-input';

        if( isset($value['error']) && $value['error'] == 1 ) {
            $data .= ' error';
        }

        if( !is_null($field['mask']) ) {
            $part = cbPart('mask', ['pattern' => $field['mask']]);
        }

        $data .= '"'. ( $part ?? '' ) .' id="_'. $hash .'" name="'. $inputName .'"';

        if( !is_null($field['placeholder']) ) {
            $data .= ' placeholder="'. cbHtml($field['placeholder']) .'"';
        }

        if( $field['widthUnit'] == 'px' ) {
            $data .= ' style="width: '. cbHtml($field['width']) . ( ( $field['widthUnit'] == 'px' ) ? 'px' : '%' ) .'"';
        }

        $data .= ' type="text" value="';

        if( isset($value['content']) ) {
            $data .= cbHtml( $value['content'] );
        }

        $data .= '">'."\n";
    }
    else
    {
        // Mit Rich-Text-Editor oder als einfaches Feld
        $editor = $field['rte'] == 1 ? cbPart('richText', ['text' => $context['lang']['content']['rte']]) : '';

        $data .= '                                                <textarea class="form-textarea"'. $editor .' name="'. $inputName .'" id="_'. $hash .'" '. (( $field['heightUnit'] == 'px' ) ? 'style="height: '. $field['height'] .'px"' : 'rows="'. $field['height'] .'"');

        if( !is_null($field['placeholder']) ) {
            $data .= ' placeholder="'. cbHtml($field['placeholder']) .'"';
        }

        $data .= '>';

        if( isset($value['content']) ) {
            $data .= cbHtml($value['content']);
        }

        $data .= "</textarea>\n";
    }

    // Zeichenzähler
    if( $field['counter'] == 1 ) {
        $data .= cbContentEditTextCounter($context, $field, $value);
    }

    if( !is_null($field['suffix']) && $field['height'] == 1 ) {
        $data .= '                                                    <label for="_'. $hash .'" class="card-content-group-suffix">'. cbHtml($field['suffix']) .'</label>'."\n";
    }

    if( ( !is_null($field['prefix']) || !is_null($field['suffix']) ) && $field['height'] == 1 ) {
        $data .= '                                                </div>'."\n";
    }

    return $data;
}



// Zeichenzähler
function cbContentEditTextCounter(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    array $value     # Inhalt und Meldungen des Feldes
): string
{
    ['lang' => $lang, 'hash' => $hash] = $context;

    $min = $field['counterMin'];
    $max = $field['counterMax'];
    $length = mb_strlen($value['content'] ?? '');

    $label = match( true ) {
        is_null($min) && is_null($max) => $lang['field']['countCharacters'],
        is_null($max)                  => sprintf($lang['field']['countCharactersMin'], $min),
        is_null($min)                  => sprintf($lang['field']['countCharactersMax'], $max),
        default                        => sprintf($lang['field']['countCharactersMinMax'], $min, $max)
    };

    // Rot bei zu wenigen oder zu vielen Zeichen, beim Tippen genauso in js/cb/counter.js
    $red = $length < ( $min ?? 0 ) || $length > ( $max ?? PHP_INT_MAX );
    $part = cbPart('counter', ['field' => '_'. $hash, 'min' => is_null($min) ? null : (int)$min, 'max' => is_null($max) ? null : (int)$max]);

    return '                                                <div class="counter'. ( $red ? ' red' : '' ) .'"'. $part .'><span>'. $length .'</span> '. cbHtml($label) ."</div>\n";
}

?>
