<?php

/* Beitragsart oder Medien-Ordner: neu erstellen und bearbeiten */

// Formularfeld-Name, z. B. contentContainer[name]
$fieldName = function( string $name ) use ( $type ): string {
    return $type->key() .'['. $name .']';
};

// Optionen eines Auswahlfelds ausgeben
$renderOptions = function( array $options, $selected ): void {
    foreach( $options as $key => $value ) {
        echo '                                            <option value="'. cbHtml($key) .'"'. ( (string)$selected === (string)$key ? ' selected' : '' ) .'>'. cbHtml($value) ."</option>\n";
    }
};

// Aktuell gewähltes Icon (nur, wenn es zur Auswahl steht)
$iconSelected = isset($form->choices->icons[$form->icon ?? '']) ? $form->icon : '';

?>
<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub('settings', $navSub['headline'], $navSub['items'], null, null);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col flex-row">
                    <h1><?php echo cbHtml($h1); ?></h1>
<?php

// Sichtbarkeit
if( $form->visibility == 'hidden' ) {
    echo '                    <span class="badge badge-lightgrey badge-invisible">'. cbHtml($lang['hidden']) ."</span>\n";
} elseif( $form->visibility == 'visible' ) {
    echo '                    <span class="badge badge-green badge-visible">'. cbHtml($lang['visible']) ."</span>\n";
}

?>
                </div>
<?php if( !empty($buttons) ) { ?>
                <div class="col">
                    <div class="buttons">
<?php

echo cbButtons($buttons);

if( isset($script) ) {
    echo $script;
}

?>
                    </div>
                </div>
<?php } ?>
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
        <div class="page-body">
            <form action="<?php echo $formUrl; ?>" class="row" method="post" accept-charset="utf-8" enctype="multipart/form-data" id="formSubmit">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="<?php echo cbHtml($zone); ?>" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3, 4] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general']); ?></span></button></li>
                                <li><button type="button" data-area="<?php echo cbHtml($zone); ?>" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="<?php echo cbHtml($zone); ?>" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['versionControl']); ?></span></button></li>
                                <li><button type="button" data-area="<?php echo cbHtml($zone); ?>" data-tab="4"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 4 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['trash']); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3, 4] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_name" name="<?php echo $fieldName('name'); ?>" type="text" value="<?php echo cbHtml($form->name); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" id="_comment" name="<?php echo $fieldName('comment'); ?>" rows="10"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_itemsPerPage"><?php echo cbHtml($lang['label']['itemsPerPage']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('itemsPerPage'); ?>" id="_itemsPerPage">
<?php $renderOptions([10 => 10, 25 => 25, 50 => 50, 100 => 100], $form->itemsPerPage); ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_sort"><?php echo cbHtml($lang['label']['sortBy']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('sort'); ?>" id="_sort">
<?php $renderOptions(cbSortAlphabet(array_intersect_key($lang['sortBy'], array_flip(Cube\Container\ContainerForm::SORT_FIELDS))), $form->sort); ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_order"><?php echo cbHtml($lang['label']['order']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('order'); ?>" id="_order">
<?php $renderOptions(['asc' => $lang['asc'], 'desc' => $lang['desc']], $form->order); ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_visibility"><?php echo cbHtml($lang['label']['visibility']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('visibility'); ?>" id="_visibility">
<?php $renderOptions(cbSortAlphabet(['hidden' => $lang['hidden'], 'visible' => $lang['visible']]), $form->visibility); ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_parent"><?php echo cbHtml($lang['label']['parent']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('parent'); ?>" id="_parent">
<?php

foreach( $form->choices->parents as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"'. ( $key === $form->parentId ? ' selected' : '' ) .'>';

    echo str_repeat(' &nbsp; &nbsp;', (int)$value['depth']);

    if( $value['depth'] > 0 ) {
        echo ' &rdca; ';
    }

    echo cbHtml($value['title']) ."</option>\n";
}

unset($key, $value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_defaultWorkflow"><?php echo cbHtml($lang['label']['defaultWorkflow']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('defaultWorkflow'); ?>" id="_defaultWorkflow">
<?php

// Workflows alphabetisch sortieren, LEER-Option voranstellen
$workflows = [0 => $lang['content']['emptyOption']] + cbSortAlphabet($form->choices->workflows);

$renderOptions($workflows, $form->defaultWorkflow ?? 0);

?>
                                        </select>
                                    </div>
                                </div>
<?php if( $type === Cube\Container\ContainerType::Content ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_checkout"><?php echo cbHtml($lang['label']['checkout']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('checkout'); ?>" id="_checkout">
<?php

$renderOptions(
    [
        '0' => $lang['container']['checkout']['direct'],
        '1' => $lang['container']['checkout']['required']
    ],
    $form->checkout ? '1' : '0'
);

// Hinweis: Ob das Einchecken eine Freigabe braucht, steht im Workflow
$workflowLink = cbHtml($lang['container']['checkout']['hintLink']);

if( $access->admin('workflow', 'view') ) {
    $workflowLink = '<a href="'. C_BACKEND_URL .'workflow/" target="_blank">'. $workflowLink .'</a>';
}

?>
                                        </select>
                                        <small class="form-hint"><?php echo sprintf( cbHtml($lang['container']['checkout']['hint']), $workflowLink ); ?></small>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_cachedrop"><?php echo cbHtml($lang['label']['cachedrop']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('cachedrop'); ?>" id="_cachedrop">
<?php

$renderOptions(
    [
        'forced' => $lang['content']['cachedrop']['forced'],
        'optional' => $lang['content']['cachedrop']['optional'],
        'never' => $lang['content']['cachedrop']['never']
    ],
    $form->cachedrop ?? 'never'
);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['icon']); ?></span></div>
                                    <div class="card-content">
                                        <input type="hidden" name="<?php echo $fieldName('icon'); ?>" id="_icon" value="<?php echo cbHtml( $iconSelected !== '' ? $iconSelected : '0' ); ?>">
                                        <button type="button" class="form-select form-select-fit icon-picker" data-modal="lightboxIcons" id="_iconPicker" title="<?php echo cbHtml($lang['container']['iconPicker']['headline']); ?>">
                                            <span class="icon-picker-preview"><?php if( $iconSelected !== '' ) { echo cbRenderSvg(C_BACKEND_PATH .'img/icon/'. $iconSelected); } ?></span>
                                            <span class="icon-picker-name"><?php echo cbHtml( $iconSelected !== '' ? $form->choices->icons[$iconSelected] : $lang['container']['iconPicker']['none'] ); ?></span>
                                        </button>
                                    </div>
                                </div>
<?php if( $container ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_defaultTemplate"><?php echo cbHtml($lang['label']['defaultTemplate']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('defaultTemplate'); ?>" id="_defaultTemplate">
<?php

// Standard-Templates alphabetisch sortieren, LEER-Option voranstellen
$templates = [0 => $lang['content']['emptyOption']] + cbSortAlphabet($form->choices->templates);

$renderOptions($templates, $form->defaultTemplate ?? 0);

?>
                                        </select>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['export']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox">
<?php

// Export: ein Häkchen je verfügbarem Format
include_once C_BACKEND_PATH .'function/function.cbExportFormats.php';

foreach( cbExportFormats() as $format => $formatName )
{
    echo '                                            <label for="_export_'. cbHtml($format) .'">
                                                <input class="form-checkbox" type="checkbox" name="'. $fieldName('export') .'[]" value="'. cbHtml($format) .'" id="_export_'. cbHtml($format) .'"'. ( in_array( $format, $form->export, true ) ? ' checked' : '' ) .'>
                                                <span class="outer"><span class="form-check-label">'. cbHtml(sprintf( $lang['content']['exportAllow'], $formatName )) .'</span></span>
                                            </label>'."\n";
}

unset($format, $formatName);

?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_versionControl"><?php echo cbHtml($lang['label']['versionControl']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_versionControl" name="<?php echo $fieldName('versionControl'); ?>"<?php echo cbPart('showWhen', ['[data-parent=versionControl]' => ['optional'], '[data-target=maxVersions]' => ['forced', 'optional']]); ?>>
<?php $renderOptions(cbSortAlphabet(['disabled' => $lang['disabled'], 'forced' => $lang['forced'], 'optional' => $lang['optional']]), $form->versionControl); ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->versionControl != 'optional' ) { echo ' x'; } ?>" data-parent="versionControl">
                                    <div class="card-label"><label for="_versionControlDefault"><?php echo cbHtml($lang['label']['versionControlDefault']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_versionControlDefault" name="<?php echo $fieldName('versionControlDefault'); ?>">
<?php $renderOptions(cbSortAlphabet(['keep' => $text['versionControl']['keep'], 'new' => $text['versionControl']['new']]), $form->versionControlDefault); ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->versionControl == 'disabled' ) { echo ' x'; } ?>" data-target="maxVersions">
                                    <div class="card-label"><label for="_maxVersions"><?php echo cbHtml($lang['label']['maxVersions']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_maxVersions" name="<?php echo $fieldName('maxVersions'); ?>">
<?php $renderOptions([10 => 10, 25 => 25, 50 => 50, 100 => 100], $form->maxVersions); ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-4<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 4 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_trash"><?php echo cbHtml($lang['label']['trash']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="<?php echo $fieldName('trash'); ?>" id="_trash"<?php echo cbPart('showWhen', ['[data-parent=trash]' => ['enabled']]); ?>>
<?php $renderOptions(cbSortAlphabet(['enabled' => $lang['enabled'], 'disabled' => $lang['disabled']]), $form->trash); ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->trash == 'disabled' ) { echo ' x'; } ?>" data-parent="trash">
                                    <div class="card-label"><label for="_recoverable"><?php echo cbHtml($lang['label']['recoverable']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_recoverable" name="<?php echo $fieldName('recoverable'); ?>">
<?php $renderOptions($lang['trash']['days'], $form->recoverable); ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $container ) { ?>
                    <input type="hidden" name="id" value="<?php echo $container->id; ?>">
<?php } ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token($container ? 'edit' : 'new', $container?->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>

<div class="modal x" id="lightboxIcons"<?php echo cbPart('iconPicker'); ?>>
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lang['container']['iconPicker']['headline']); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <div class="icon-picker-search">
                <input class="form-input focus" id="iconPickerSearch" type="search" placeholder="<?php echo cbHtml($lang['container']['iconPicker']['search']); ?>" aria-label="<?php echo cbHtml($lang['container']['iconPicker']['search']); ?>" autocomplete="off">
            </div>
            <div class="fields icon-picker-list" id="iconPickerList">
<?php

// Erste Kachel: kein Icon
echo '                <button type="button" class="select'. ( $iconSelected === '' ? ' a' : '' ) .'" data-icon="0" data-search="'. cbHtml($lang['container']['iconPicker']['none']) .'" title="'. cbHtml($lang['container']['iconPicker']['none']) .'">
                    <span class="icon-picker-none"></span>
                    <span>'. cbHtml($lang['container']['iconPicker']['none']) .'</span>
                </button>'."\n";

// Alle auswählbaren Icons (bereits nach Übersetzung sortiert)
foreach( $form->choices->icons as $iconFile => $iconName ) {
    echo '                <button type="button" class="select'. ( $iconSelected === (string)$iconFile ? ' a' : '' ) .'" data-icon="'. cbHtml($iconFile) .'" data-search="'. cbHtml($iconName .' '. pathinfo($iconFile, PATHINFO_FILENAME)) .'" title="'. cbHtml($iconName) .'">
                    '. cbRenderSvg(C_BACKEND_PATH .'img/icon/'. $iconFile) .'
                    <span>'. cbHtml($iconName) .'</span>
                </button>'."\n";
}

unset($iconFile, $iconName);

?>
            </div>
            <p class="x" id="iconPickerEmpty"><?php echo cbHtml($lang['container']['iconPicker']['noResults']); ?></p>
        </div>
    </div>
    <div class="modal-blur"></div>
</div>
