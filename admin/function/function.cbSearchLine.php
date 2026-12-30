<?php

/* Suche: Erzeugt einen ODER-Block */

function cbSearchLine(
    array $lang,        # Sprachdatei
    $area,         # Bereich
    $containerId,  # Container-ID
    $fieldId,      # Feld-ID
    $setId,        # Set-ID
    $lineArray,    # Array mit Suchkriterien einer Line
    $fields        # Array mit allen durchsuchbaren Feldern
)
{
    // Wenn kein Set übergeben wurde, wird ein leeres Set erstellt
    if( empty($lineArray) )
    {
        $lineArray = [];
        $lineArray[cbRandomString()] = [
            'condition' => 'include',
            'field'     => '',
            'operator'  => 'equal',
            'value'     => ''
        ];
    }

    // Ausgabe
    $data = '';

    foreach( $lineArray as $lineId => $line )
    {
        $data .= '                                        <div class="card-search-row" data-line="'. $lineId .'">
                                            <div class="card-search-condition">
                                                <select class="form-select" name="search['. $setId .']['. $lineId .'][condition]" aria-label="'. cbHtml($lang['aria']['searchCondition']) .'">
                                                    <option value="include"';

        $data .= ( ( $line['condition'] == 'include' ) ? ' selected' : '' );

        $data .= '>'. cbHtml($lang['search']['include'] ) .'</option>
                                                    <option value="exclude"';

        $data .= ( ( $line['condition'] == 'exclude' ) ? ' selected' : '' );

        $data .= '>'. cbHtml($lang['search']['exclude'] ) .'</option>
                                                </select>
                                            </div>
                                            <div class="card-search-field">
                                                <select class="form-select" name="search['. $setId .']['. $lineId .'][field]" aria-label="'. cbHtml($lang['aria']['searchField']) .'">'."\n";

        // Auswahl aller Felder erzeugen
        foreach( $fields as $fieldName => $field ) {
            $data .= '                                                    <option value="'. $fieldName .'" data-type="'. $field['type'] .'"'. ( ( $line['field'] == $fieldName ) ? ' selected' : '' ) .'>'. cbHtml($field['name'] ) ."</option>\n";
        }

        $data .= '                                                </select>
                                            </div>
                                            <div class="card-search-operator">
                                                <select class="form-select" name="search['. $setId .']['. $lineId .'][operator]" aria-label="'. cbHtml($lang['aria']['searchOperator']) .'" data-hide="'. cbHtml($setId) .'-'. cbHtml($lineId) .'">'."\n";

        // Operatoren
        foreach( $lang['search']['operator'] as $key => $name )
        {
            $data .= '                                                    <option value="'. $key .'"';

            $data .= ( $line['type'] != 'boolean' && in_array( $key, ['booleanTrue', 'booleanFalse'] ) ) ? ' class="x"' :'';

            $data .= ( $line['type'] == 'select' && !in_array( $key, ['equal', 'empty'] ) ) ? ' class="x"' :'';

            $data .= ( $line['operator'] == $key ) ? ' selected' :'';

            $data .= '>'. cbHtml($name ) ."</option>\n";
        }

        $data .= '                                                </select>
                                            </div>
                                            <div class="card-search-value" data-value="'. cbHtml($setId) .'-'. cbHtml($lineId) .'">'."\n";

        // Eingabefeld erzeugen
        include_once(C_BACKEND_PATH .'function/function.cbSearchField.php');
        $data .= cbSearchField(
            $area,              # Bereich
            $setId,             # Set-ID
            $lineId,            # Line-ID
            $line['field'],     # Feldname
            $line['operator'],  # Operator
            $line['value'],     # Wert (optional)
            $fields             # Array mit allen durchsuchbaren Feldern
        );

        $data .= '                                            </div>
                                            <div class="card-search-action">
                                                <button type="button" data-search-or class="btn btn-blue">'. cbHtml($lang['search']['or']) .'</button>
                                                <button type="button" data-search-delete class="icon" title="'. cbHtml($lang['search']['remove']) .'">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/trash.svg') .'</button>
                                            </div>
                                        </div>'."\n";
    }

    return $data;
}

?>