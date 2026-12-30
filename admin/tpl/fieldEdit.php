<?php

// Eingabemaske einer Auswahl, eines Links oder einer Relation: welche Einstellungen dazu gehören
$modeSwitch = cbPart('showWhen', [
    '._subfield' => ['select', 'radio', 'checkbox', 'lookup'],
    '._selectAllOption' => ['checkbox'],
    '._emptyOption' => ['select'],
    '._sortable' => ['embed', 'lookup'],
    '._inherit' => ['embed']
]);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub($zone, $navSub['headline'], $navSub['items']);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col">
                    <h1><?php echo cbHtml($h1); ?></h1>
                </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
            </div>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
        <div class="page-body">
            <form action="<?php echo $formUrl; ?>" class="row" method="post" accept-charset="utf-8" enctype="multipart/form-data" id="formSubmit"<?php echo Cube\Http\UploadLimit::attributes($lang); ?>>
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
<?php

foreach( $tabs->all() as $number => $tab )
{
    // Bei der Checkbox gibt es nichts zu wechseln
    if( $type === 'checkbox' ) {
        echo '                                <li><span class="a"><span>'. cbHtml($lang['tab'][$tab]) ."</span></span></li>\n";
    } else {
        echo '                                <li><button type="button" data-area="fields" data-tab="'. $number .'"'. ( $number === $tabs->active ? ' class="a"' : '' ) .'><span>'. cbHtml($lang['tab'][$tab]) ."</span></button></li>\n";
    }
}

?>
                            </ul>
                        </div>

                        <div class="card-body">

<?php foreach( $tabs->all() as $number => $tab ) { ?>
                            <div class="card-fieldset _tab-<?php echo $number . ( $number === $tabs->active ? '' : ' x' ); ?>"<?php if( $tab === 'response' ) { echo cbPart('actionMappings'); } ?>>
<?php

foreach( $tabs->parts($tab) as $part ) {
    include __DIR__ ."/fieldEdit/$part.php";
}

?>
                            </div>

<?php } ?>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $param['action'] == 'edit' ) { ?>
                    <input type="hidden" name="id" value="<?php echo cbHtml($param['id']); ?>">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('edit', (int)$param['id']); ?>">
<?php } else { ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('new', $container->id); ?>">
<?php } ?>
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
