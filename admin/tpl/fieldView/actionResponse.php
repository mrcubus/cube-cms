<?php

/* Reiter "Antwort", Feldtyp Aktion: lesen */

$action = is_array($field['action'] ?? null) ? $field['action'] : [];

$conditionLabels = ['always' => 'conditionAlways', 'empty' => 'conditionEmpty', 'filled' => 'conditionFilled', 'equals' => 'conditionEquals', 'notEquals' => 'conditionNotEquals'];
$positionLabels = ['replace' => 'positionReplace', 'before' => 'positionBefore', 'after' => 'positionAfter'];

?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['response']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml( ( $action['response'] ?? 'single' ) == 'multiple' ? $lang['fieldAction']['responseMultiple'] : $lang['fieldAction']['responseSingle'] ); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php

// Zuordnungen wie Absätze darstellen: je Zuordnung ein Block mit ihren Einstellungen
if( !empty($action['mappings']) )
{
    // Eine Zeile innerhalb einer Zuordnung
    $mappingRow = function( string $label, string $html ): string {
        return '                                                            <div class="card-field card-field-inline">
                                                                <div class="card-label"><span class="label">'. cbHtml($label) .'</span></div>
                                                                <div class="card-content">
                                                                    <div class="card-plaintext"><p>'. $html .'</p></div>
                                                                </div>
                                                            </div>'."\n";
    };

?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['mappings']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-embeds">
<?php

    foreach( $action['mappings'] as $mapping )
    {
        $mappingFieldId = (int) ( $mapping['fieldId'] ?? 0 );

        echo '                                                    <div class="card-embed">
                                                        <div class="card-body">
                                                            <div class="card-fieldset">'."\n";

        // Reihenfolge wie in der Bearbeiten-Maske: Schlüssel, Zielfeld, Bedingung, Werte, Position, Trenner

        // Schlüssel
        if( ( $mapping['key'] ?? '' ) !== '' ) {
            echo $mappingRow( $lang['fieldAction']['key'], '<code>'. cbHtml($mapping['key']) .'</code>' );
        }

        // Zielfeld
        if( isset($choices->action[$mappingFieldId]) ) {
            echo $mappingRow( $lang['fieldAction']['targetField'], cbHtml($choices->action[$mappingFieldId]['label']) .' <code>'. cbHtml($choices->action[$mappingFieldId]['fieldname']) .'</code>' );
        } else {
            echo $mappingRow( $lang['fieldAction']['targetField'], '–' );
        }

        // Bedingung (mit Werten bei "gleich"/"ungleich")
        echo $mappingRow( $lang['fieldAction']['condition'], cbHtml($lang['fieldAction'][$conditionLabels[$mapping['condition'] ?? 'always'] ?? 'conditionAlways']) );

        if( !empty($mapping['values']) ) {
            echo $mappingRow( $lang['fieldAction']['values'], implode( '<br>', array_map( 'cbHtml', $mapping['values'] ) ) );
        }

        // Position und Trenner (nur bei Text-Zielfeldern relevant)
        if( ( $choices->action[$mappingFieldId]['type'] ?? '' ) == 'text' )
        {
            echo $mappingRow( $lang['fieldAction']['position'], cbHtml($lang['fieldAction'][$positionLabels[$mapping['position'] ?? 'replace'] ?? 'positionReplace']) );

            if( ( $mapping['position'] ?? 'replace' ) != 'replace' ) {
                    echo $mappingRow( $lang['fieldAction']['separator'], '<code>'. cbHtml( str_replace(["\n", "\t"], ['\n', '\t'], $mapping['separator'] ?? '') ) .'</code>' );
            }
        }

        echo '                                                            </div>
                                                        </div><!--card-body-->
                                                    </div>'."\n";
    }

?>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
