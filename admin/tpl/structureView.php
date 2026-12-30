<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub( $zone, $navSub['headline'], $navSub['items'], null, null);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col">
                    <h1><?php echo cbHtml($h1); ?></h1>
                </div>
<?php

if( !empty($buttons) )
{
    echo '            <div class="col">
                <div class="buttons">'."\n";

    if( !empty($buttons) )
    {
        echo cbButtons($buttons);

        if( isset($script) ) {
            echo $script;
        }
    }

    echo "                </div>
            </div>\n";
}

?>
            </div>
        </div>

        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">

                        <div class="card-tabs">
                            <ul>
<?php

foreach( $structure->tabs as $tabId => $tabName )
{
    echo '                                <li><button type="button"';

    if( (string)$tabId === $activeTab ) { echo ' class="a"'; }

    echo ' data-area="structure" data-tab="'. cbHtml($tabId) .'"><span>'. cbHtml($tabName) ."</span></button></li>\n";
}

?>
                            </ul>
                        </div>

                        <div class="card-body">
<?php

foreach( $structure->tabs as $tabId => $tabName )
{
    echo '                            <div class="card-fieldset _tab-'. cbHtml($tabId);

    if( (string)$tabId !== $activeTab ) { echo ' x'; }

    echo '" data-group="'. cbHtml($tabId) .'">'."\n";

    foreach( $structure->fieldsets[$tabId]['rows'] ?? [] as $rowId => $row )
    {
        echo '                                <div class="card-inside">
                                    <div class="card-inside-body card-inside-body-read">'."\n";

        if( isset($row['headline']) && $row['headline'] != '' )
        {
            echo '                                        <div class="card-field card-field-inline">
                                            <div class="card-headline">
                                                <h2>'. cbHtml($row['headline']) .'</h2>
                                            </div>
                                        </div>'."\n";
        }

        echo '                                        <div class="flex">'."\n";

        foreach( $row['blocks'] ?? [] as $blockId => $block )
        {
            echo '                                            <div class="block">'."\n";

            foreach( $block as $_field => $fieldId )
            {
                // Nur ausgeben, wenn das Feld in der Feldliste vorhanden ist und sein Ziel-Container nicht im Papierkorb liegt
                if( isset($fields[$fieldId]) && !$fields[$fieldId]['isTrashed'] )
                {
                    echo '                                                <a href="'. C_BACKEND_URL .'fields/?'. cbBuildQuery(['id' => $fieldId]) .'" class="field badge badge-';

                    echo cbFieldBadgeColor($fields[$fieldId]['type']);

                    echo ' badge-field-'. $fields[$fieldId]['type'] .'" data-id="'. $fieldId .'"><span>'. cbHtml($fields[$fieldId]['label']) ."</span></a>\n";
                }
            }

            echo "                                            </div>\n";
        }

        echo "                                        </div>\n";


        echo "                                    </div><!--card-inside-body-->
                                </div><!--card-inside-->\n\n";
    }

    echo "                            </div><!--card-fieldset-->\n\n";

}

?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
