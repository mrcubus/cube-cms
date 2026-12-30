<?php

use Cube\View\OpenTab;

$tab = new OpenTab($_SESSION[$zone]['tab'] ?? null, [1, 2, 3]);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub('settings', $navSub['headline'], $navSub['items']);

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
    echo '                <span class="badge badge-lightgrey badge-invisible">'. cbHtml($lang['hidden']) ."</span>\n";
} elseif( $form->visibility == 'visible' ) {
    echo '                <span class="badge badge-green badge-visible">'. cbHtml($lang['visible']) ."</span>\n";
}

?>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
            </div>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
        <div class="page-body">
            <form action="<?php echo $formUrl; ?>" class="row" method="post" accept-charset="utf-8" enctype="multipart/form-data" id="formSubmit">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="settingsRule" data-tab="1"<?php echo $tab->button(1); ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsRule" data-tab="2"<?php echo $tab->button(2); ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="settingsRule" data-tab="3"<?php echo $tab->button(3); ?>><span><?php echo cbHtml($lang['tab']['trash'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php echo $tab->panel(1); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="ruleContainer[name]" id="_name" value="<?php echo cbHtml($form->name); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea name="ruleContainer[comment]" class="form-textarea" id="_comment" rows="10"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php echo $tab->panel(2); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_itemsPerPage"><?php echo cbHtml($lang['label']['rulesPerPage']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_itemsPerPage" name="ruleContainer[itemsPerPage]">
<?php

foreach( $form::ITEMS_PER_PAGE as $key )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->itemsPerPage == $key ) {
        echo ' selected';
    }

    echo '>'. $key .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_sort"><?php echo cbHtml($lang['label']['sortBy']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="ruleContainer[sort]" id="_sort">
<?php

foreach( cbSortAlphabet(array_intersect_key($lang['sortBy'], array_flip($form::SORT_FIELDS))) as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->sort == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_order"><?php echo cbHtml($lang['label']['order']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="ruleContainer[order]" id="_order">
<?php

$order = [
    'asc' => $lang['asc'],
    'desc' => $lang['desc']
];

foreach( $order as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->order == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_visibility"><?php echo $lang['label']['visibility']; ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="ruleContainer[visibility]" id="_visibility">
<?php

$visibility = cbSortAlphabet([
    'hidden' => $lang['hidden'],
    'visible' => $lang['visible']
]);

foreach( $visibility as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->visibility == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_parent"><?php echo cbHtml($lang['label']['parent']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="ruleContainer[parent]" id="_parent">
<?php

foreach( $form->parents as $key => $value )
{
    echo '                                            <option value="'. $key .'"'. ( $key === $form->parentId ? ' selected' : '' ) .'>';

    for( $i=0; $i < $value['depth']; $i++) {
        echo " &nbsp; &nbsp;";
    }

    if( $value['depth'] > 0 ) {
        echo ' &rdca; ';
    }

    echo cbHtml($value['title']) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-3<?php echo $tab->panel(3); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_trash"><?php echo cbHtml($lang['label']['trash']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_trash" name="ruleContainer[trash]"<?php echo cbPart('showWhen', ['[data-parent=trash]' => ['enabled']]); ?>>
<?php

$trash = cbSortAlphabet([
    'enabled' => $lang['enabled'],
    'disabled' => $lang['disabled']
]);

foreach( $trash as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->trash == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->trash == 'disabled' ) { echo ' x'; } ?>" data-parent="trash">
                                    <div class="card-label required"><label for="_recoverable"><?php echo cbHtml($lang['label']['recoverable'] ); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_recoverable" name="ruleContainer[recoverable]">
<?php

foreach( $form::RECOVERABLE as $key )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->recoverable == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($lang['trash']['days'][$key]) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $folder ) { ?>
                    <input type="hidden" name="id" value="<?php echo $folder->id; ?>">
<?php } ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token($folder ? 'edit' : 'new', $folder?->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
