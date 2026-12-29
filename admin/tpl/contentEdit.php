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
                <div class="col flex-row">
                    <h1><?php echo cbHtml($h1); ?></h1>
<?php if( $post ) { include C_BACKEND_PATH .'tpl/contentStatus.php'; } ?>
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

<?php if( isset($errors) && !empty($errors) ) { ?>
        <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '            <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. cbHtml($error) ."</span></li>\n";
}
unset($error);

?>
        </ul>
<?php } ?>
<?php if( !empty($conflict) ) { ?>
        <div class="approval-box" id="conflict">
<?php

// Beitrag wurde inzwischen geändert: Unterschiede zu den Eingaben und Auswahl (siehe cbPostConflict)
if( empty($conflict['fields']) ) {
    echo '            <p>'. cbHtml($lang['content']['conflict']['noFields']) ."</p>\n";
}
else
{
    echo '            <p><strong>'. cbHtml($lang['content']['conflict']['fields']) ."</strong></p>\n            <ul>\n";

    foreach( $conflict['fields'] as $conflictFieldId => $conflictValue ) {
        echo '                <li><strong>'. cbHtml($area->fields['view'][$conflictFieldId]['label']) .'</strong>'. ( is_null($conflictValue) ? '' : ': '. cbHtml( $conflictValue === '' ? $lang['content']['conflict']['empty'] : $conflictValue ) ) ."</li>\n";
    }
    echo "            </ul>\n";
}

?>
            <p><?php echo cbHtml($lang['content']['conflict']['hint']); ?></p>
            <div class="buttons">
<?php if( !is_null($conflict['state']) ) { ?>
                <button type="submit" form="formSubmit" name="stateAccept" value="<?php echo cbHtml($conflict['state']); ?>" class="btn btn-red"><?php echo cbHtml($lang['content']['conflict']['overwrite']); ?></button>
<?php } ?>
                <a href="<?php echo cbHtml($formUrl); ?>" class="btn btn-blue"><?php echo cbHtml($lang['content']['conflict']['reload']); ?></a>
            </div>
        </div>
<?php } ?>
<?php if( !empty($version) ) { ?>
        <div class="approval-box" id="restore">
            <p><strong><?php echo cbHtml( sprintf($lang['content']['version']['loaded'], $version['version'], date('d.m.Y, '. $timeFormat, strtotime((string)$version['changed']))) ); ?></strong> <?php echo cbHtml($lang['content']['version']['loadedHint']); ?></p>
<?php include C_BACKEND_PATH .'tpl/contentVersionLost.php'; ?>
        </div>
<?php } ?>
<?php if( $area->structure['edit'] !== null ) { ?>
        <div class="page-body">
            <form action="<?php echo $formUrl; ?>" class="row" method="post" accept-charset="utf-8" enctype="multipart/form-data" id="formSubmit"<?php echo Cube\Http\UploadLimit::attributes($lang); ?>>
                <div class="col">
                    <div class="card">
<?php

// Versionierung „optional“: eigener Tab mit der Wahl, ob der bisherige Stand gesichert wird
$extraTab = [];

if( $post && !$isCopy && $container['versionControl'] == 'optional' )
{
    $newVersion = isset($_POST['submitForm']) ? isset($_POST['newVersion']) : ( !empty($version) || $container['versionControlDefault'] == 'new' );

    $extraTab = [
        'name' => $lang['tab']['versionControl'],
        'html' => '                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><label for="_newVersion">'. cbHtml($lang['label']['newVersion']) .'</label></div>
                                            <div class="card-content">
                                                <div class="card-content-checkbox">
                                                    <label for="_newVersion">
                                                        <input class="form-checkbox" id="_newVersion" name="newVersion" type="checkbox" value="1"'. ( $newVersion ? ' checked' : '' ) .'>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($lang['content']['version']['keep']) .'</span></span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>'."\n"
    ];
}

// Inhalt ausgeben
echo cbContentEdit(
    $lang,            # Sprachdatei
    $pdo,             # DB-Verbindung
    $permission,      # Zugriffsrechte
    $timeFormat,
    $postId,          # Post-ID
    $zone,            # Zone
    $container,       # Container-Daten (Array)
    $area->structure['edit'],  # Struktur-Array
    $area->fields['edit'],     # Array aller Felder
    $content,         # Inhalt (Array)
    $path,            # Pfad (für Formular-Felder)
    $param,           # URL-Parameter
    $errors,          # Aufgetretene Fehler
    $extraTab         # Zusätzlicher Tab
);

?>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $post ) { ?>
                    <input type="hidden" name="id" value="<?php echo $post->id; ?>">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('edit', $post->id); ?>">
                    <input type="hidden" name="state" value="<?php echo cbHtml($state ?? ''); ?>">
<?php } else { ?>
                    <input type="hidden" name="id" value="<?php echo $area->id; ?>">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('new', $area->id); ?>">
<?php } ?>
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
<?php } ?>
    </div>
</div>
<?php if( $area->structure['edit'] !== null ) { ?>

<?php include C_BACKEND_PATH .'tpl/fieldHelpModal.php'; ?>
<?php } ?>
