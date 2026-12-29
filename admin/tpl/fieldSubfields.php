<?php

/* Auswahl des zusätzlichen Felds einer Relation, auch nachgeladen (Ajax\SubfieldPart) */

// LEER-Option hinzufügen
$subfields = [0 => $lang['content']['emptyOption']] + $subfields;

foreach( $subfields as $subfieldId => $subfieldLabel )
{
    echo '                                                    <option value="'. cbHtml($subfieldId) .'"';

    if( isset($field['subfield']['id']) && $field['subfield']['id'] == $subfieldId ) {
        echo ' selected';
    }

    echo '>'. cbHtml($subfieldLabel) ."</option>\n";
}
