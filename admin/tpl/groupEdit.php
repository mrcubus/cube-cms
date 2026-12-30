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
    echo '                <span class="badge badge-lightgrey badge-invisible">'. cbHtml($lang['hidden']) ."</span>\n";
} elseif( $form->visibility == 'visible' ) {
    echo '                <span class="badge badge-green badge-visible">'. cbHtml($lang['visible']) ."</span>\n";
}

echo '                <span class="badge badge-'. ( $form->isActive() ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$form->isActive() ? 'active' : 'inactive']) ."</span>\n";

?>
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
        <div class="page-body">
            <form action="<?php echo $formUrl; ?>" class="row" method="post" accept-charset="utf-8" enctype="multipart/form-data" id="formSubmit">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="settingsGroup" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 5] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsGroup" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="settingsGroup" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['status'] ); ?></span></button></li>
<?php if( $form->options->withRole ) { ?>
                                <li><button type="button" data-area="settingsGroup" data-tab="4"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 4 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['role'] ); ?></span></button></li>
<?php } ?>
                                <li><button type="button" data-area="settingsGroup" data-tab="5"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 5 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['trash'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 5] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="group[name]" id="_name" value="<?php echo cbHtml($form->name); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea name="group[comment]" class="form-textarea" id="_comment" rows="10"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_itemsPerPage"><?php echo cbHtml($lang['label']['usersPerPage']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_itemsPerPage" name="group[itemsPerPage]">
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
                                        <select class="form-select form-select-fit" name="group[sort]" id="_sort">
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
                                        <select class="form-select form-select-fit" name="group[order]" id="_order">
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
                                        <select class="form-select form-select-fit" name="group[visibility]" id="_visibility">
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
                                        <select class="form-select form-select-fit" name="group[parent]" id="_parent">
<?php

foreach( $form->options->parents as $key => $value )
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

                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_status"><?php echo cbHtml($lang['label']['status']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_status" name="group[status]">
<?php

$status = cbSortAlphabet([
    'active' => $lang['status']['active'],
    'inactive' => $lang['status']['inactive']
]);

foreach( $status as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"';

    if( $form->status == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_valid"><?php echo cbHtml($lang['label']['valid']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_valid" name="group[valid]"<?php echo cbPart('showWhen', ['[data-parent=valid]' => ['limited']]); ?>>
<?php

$valid = cbSortAlphabet([
    'limited' => $lang['limited'],
    'permanent' => $lang['permanent']
]);

foreach( $valid as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"';

    if( $form->valid == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->valid == 'permanent' ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label required"><label for="_validFromDate"><?php echo cbHtml($lang['label']['validFrom']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div><input class="form-input" id="_validFromDate" name="group[validFrom][date]" type="date" value="<?php echo cbHtml($form->period->from['date']); ?>"></div>
                                            <div><input class="form-input" id="_validFromTime" aria-label="<?php echo cbHtml($lang['label']['validFrom'] .': '. $lang['aria']['time']); ?>" name="group[validFrom][time]" type="time" value="<?php echo $form->period->from['time']; ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->valid == 'permanent' ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label required"><label for="_validTillDate"><?php echo cbHtml($lang['label']['validTill']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div><input class="form-input" id="_validTillDate" name="group[validTill][date]" type="date" value="<?php echo cbHtml($form->period->till['date']); ?>"></div>
                                            <div><input class="form-input" id="_validTillTime" aria-label="<?php echo cbHtml($lang['label']['validTill'] .': '. $lang['aria']['time']); ?>" name="group[validTill][time]" type="time" value="<?php echo $form->period->till['time']; ?>"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
<?php if( $form->options->withRole ) { ?>

                            <div class="card-fieldset _tab-4<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 4 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_role"><?php echo cbHtml($lang['label']['role']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_role" name="group[role]">
<?php

foreach( $form->options->roles as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"';

    if( (int)$form->roleId === $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                            </div>
<?php } ?>
                            <div class="card-fieldset _tab-5<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 5 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_trash"><?php echo cbHtml($lang['label']['trash']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_trash" name="group[trash]"<?php echo cbPart('showWhen', ['[data-parent=trash]' => ['enabled']]); ?>>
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
                                    <div class="card-label"><label for="_recoverable"><?php echo cbHtml($lang['label']['recoverable'] ); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_recoverable" name="group[recoverable]">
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
<?php if( $group ) { ?>
                    <input type="hidden" name="id" value="<?php echo $group->id; ?>">
<?php } ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token($group ? 'edit' : 'new', $group?->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
