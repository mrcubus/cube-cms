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

    if( !empty($buttons) ) {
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
<?php if( !empty($errors) ) { ?>
        <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '            <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. cbHtml($error) ."</span></li>\n";
}
unset($error);

?>
        </ul>
<?php } ?>

        <div class="page-body" id="structure"<?php echo cbPart('structure', ['newTab' => $lang['content']['structure']['newTabName'], 'tabName' => $lang['content']['structure']['tabName'], 'headline' => $lang['content']['structure']['blockHeadline'], 'aria' => $lang['aria']]); ?>>
            <form accept-charset="utf-8" action="<?php echo $formUrl; ?>" class="row" enctype="multipart/form-data" id="formSubmit" method="post">

                <!-- In der Textarea wird die Struktur gespeichert und dann verarbeitet -->
                <textarea class="x" id="serial" name="structure[serial]" style="border: 1px solid red;width:1400px;height:300px"></textarea>

                <div class="col">
                    <div class="card">

                        <div class="card-tabs">
                            <ul>
<?php

foreach( $structure->tabs as $tabId => $tabName )
{
    echo '                                <li><button type="button" class="';

    if( count($structure->tabs) > 1 ) { echo 'more'; }

    if( (string)$tabId === $activeTab ) { echo ' a'; }

    echo '" data-area="structure" data-tab="'. cbHtml($tabId) .'"><span>'. cbHtml($tabName) .'</span></button><button type="button" class="deleteTab';

    if( count($structure->tabs) < 2 ) { echo ' x'; }

    echo '" aria-label="'. cbHtml($lang['aria']['tabDelete'] .': '. $tabName) .'"></button></li>'."\n";
}

?>
                                <li class="last"><button type="button" class="btn btn-blue btn-icon addTab"><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/plus.svg'); ?><?php echo cbHtml($lang['content']['structure']['addTab']); ?></button></li>
                            </ul>
                        </div>

                        <div class="card-body">

<?php

foreach( $structure->tabs as $tabId => $tabName )
{
    echo '                            <div class="card-fieldset _tab-'. cbHtml($tabId);

    if( (string)$tabId !== $activeTab ) { echo ' x'; }

    echo '" data-group="'. cbHtml($tabId) .'">
                                <div class="card-field card-field-inline _tabNames" data-tab="'. cbHtml($tabId) .'">
                                    <div class="card-label"><label for="_tabName'. cbHtml($tabId) .'">'. cbHtml($lang['content']['structure']['tabName']) .'</label></div>
                                    <div class="card-content"><input class="form-input tabText" data-tab="'. cbHtml($tabId) .'" id="_tabName'. cbHtml($tabId) .'" name="structure[headline'. cbHtml($tabId) .']" type="text" value="'. cbHtml($tabName) .'"></div>
                                </div>'."\n";

    foreach( $structure->fieldsets[$tabId]['rows'] ?? [] as $rowId => $row )
    {
        echo '                                <div class="card-inside">
                                    <div class="card-inside-body">
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><label for="_text--'. $rowId .'">'. cbHtml($lang['content']['structure']['blockHeadline']) .'</label></div>
                                            <div class="card-content">
                                                <input class="form-input headline" id="_text--'. $rowId .'" type="text" value="';

        echo ( isset($row['headline']) && $row['headline'] != '' ) ? cbHtml($row['headline']) : '';

        echo '" name="structure[headline-'. md5(serialize($tabId . $rowId)) .']">
                                            </div>
                                        </div>
                                        <div class="flex">'."\n";

        foreach( $row['blocks'] ?? [] as $blockId => $block )
        {
            echo '                                            <div class="block">'."\n";

            foreach( $block as $_field => $fieldId )
            {
                // Nur ausgeben, wenn das Feld in der Feldliste vorhanden ist
                if( isset($fields[$fieldId]) )
                {
                    echo '                                                <div class="field badge badge-';

                    echo cbFieldBadgeColor($fields[$fieldId]['type']);

                    echo ' badge-field-'. $fields[$fieldId]['type'] .'" data-id="'. $fieldId .'"><span>'. cbHtml($fields[$fieldId]['label']) . ( $fields[$fieldId]['isTrashed'] ? ' ('. cbHtml($lang['content']['structure']['targetTrashed']) .')' : '' ) .'</span><button type="button" class="removeField" aria-label="'. cbHtml($lang['aria']['fieldRemove']) .'"></button></div>'."\n";
                }
            }

            echo '                                                <button type="button" class="deleteBlock" aria-label="'. cbHtml($lang['aria']['blockDelete']) .'"></button>
                                            </div>'."\n";
        }

        echo '                                        </div>'."\n";


        echo '                                    </div><!--card-inside-body-->
                                    <button type="button" class="addBlock" aria-label="'. cbHtml($lang['aria']['blockAdd']) .'"></button>
                                    <button type="button" class="deleteRow" aria-label="'. cbHtml($lang['aria']['rowDelete']) .'"></button>
                                </div><!--card-inside-->'."\n\n";
    }

    echo "                            </div><!--card-fieldset-->\n\n";
}

?>
                        </div>

                        <div class="card-footer card-footer-white">
                            <div class="col">
                                <div class="buttons">
                                    <button type="button" class="btn btn-blue btn-icon addRow"><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/plus.svg'); ?><?php echo cbHtml($lang['content']['structure']['addRow']); ?></button>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <div class="col sidebar">
                    <div class="fixed">
                        <div class="page-body">
                            <div class="card">
                                <h4><?php echo cbHtml($lang['content']['structure']['availableFields']); ?></h4>
                                <div class="structure-fields">
<?php foreach( $available as $fieldId => $field ) { ?>
                                    <div class="field badge badge-<?php

echo cbFieldBadgeColor($field['type']);

?> badge-field-<?php echo cbHtml($field['type']); ?>" data-id="<?php echo $fieldId; ?>"><span><?php echo cbHtml($field['label']); ?></span><button type="button" class="removeField" aria-label="<?php echo cbHtml($lang['aria']['fieldRemove']); ?>"></button></div>
<?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
                    <input type="hidden" name="container" value="<?php echo cbHtml($container->id); ?>">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('edit', $container->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
