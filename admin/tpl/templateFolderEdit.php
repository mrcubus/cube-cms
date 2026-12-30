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
                                <li><button type="button" data-area="settingsTemplate" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 5] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsTemplate" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="settingsTemplate" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['versionControl'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsTemplate" data-tab="4"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 4 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['caching'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsTemplate" data-tab="5"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 5 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['trash'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 5] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="templateContainer[name]" id="_name" value="<?php echo cbHtml($form->name); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea name="templateContainer[comment]" class="form-textarea" id="_comment" rows="10"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_itemsPerPage"><?php echo cbHtml($lang['label']['templatesPerPage']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_itemsPerPage" name="templateContainer[itemsPerPage]">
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
                                        <select class="form-select form-select-fit" name="templateContainer[sort]" id="_sort">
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
                                        <select class="form-select form-select-fit" name="templateContainer[order]" id="_order">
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
                                        <select class="form-select form-select-fit" name="templateContainer[visibility]" id="_visibility">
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
                                        <select class="form-select form-select-fit" name="templateContainer[parent]" id="_parent">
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

                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_versionControl"><?php echo cbHtml($lang['label']['versionControl']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="templateContainer[versionControl]" id="_versionControl"<?php echo cbPart('showWhen', ['[data-parent=versionControl]' => ['optional'], '[data-target=maxVersions]' => ['forced', 'optional']]); ?>>
<?php

$versionControl = cbSortAlphabet([
    'disabled' => $lang['disabled'],
    'forced' => $lang['forced'],
    'optional' => $lang['optional']
]);

foreach( $versionControl as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->versionControl == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->versionControl != 'optional' ) { echo ' x'; } ?>" data-parent="versionControl">
                                    <div class="card-label"><label for="_versionControlDefault"><?php echo cbHtml($lang['label']['versionControlDefault']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="templateContainer[versionControlDefault]" id="_versionControlDefault">
<?php

$versionControlDefault = cbSortAlphabet([
    'keep' => $lang['templateContainer']['versionControl']['keep'],
    'new' => $lang['templateContainer']['versionControl']['new']
]);

foreach( $versionControlDefault as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->versionControlDefault == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->versionControl == 'disabled' ) { echo ' x'; } ?>" data-target="maxVersions">
                                    <div class="card-label"><label for="_maxVersions"><?php echo cbHtml($lang['label']['maxVersions']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="templateContainer[maxVersions]" id="_maxVersions">
<?php

foreach( $form::MAX_VERSIONS as $key )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->maxVersions == $key ) {
        echo ' selected';
    }

    echo '>'. $key .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-4<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 4 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_caching"><?php echo cbHtml($lang['label']['caching']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="templateContainer[caching]" id="_caching"<?php echo cbPart('showWhen', ['[data-parent=caching]' => ['enabled']]); ?>>
<?php

$caching = cbSortAlphabet([
    'disabled' => $lang['disabled'],
    'enabled' => $lang['enabled']
]);

foreach( $caching as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->caching == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->caching == 'disabled' ) { echo ' x'; } ?>" data-parent="caching">
                                    <div class="card-label"><label for="_cachetime"><?php echo cbHtml($lang['label']['cachetime']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 200px">
                                            <input class="form-input" id="_cachetime" name="templateContainer[cachetime]" type="text" value="<?php echo cbHtml($form->cachetime); ?>">
                                            <label for="_cachetime" class="card-content-group-suffix"><?php echo cbHtml($lang['minutes']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->caching == 'disabled' ) { echo ' x'; } ?>" data-parent="caching">
                                    <div class="card-label"><label for="_cacheChange"><?php echo cbHtml($lang['label']['cacheChange']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_cacheChange">
                                                <input class="form-toggle" type="checkbox" name="templateContainer[cacheChange]" id="_cacheChange" value="1"<?php echo ( $form->cacheChange ? ' checked' : ''); ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->caching == 'disabled' ) { echo ' x'; } ?>" data-parent="caching">
                                    <div class="card-label"><label for="_cachedrop"><?php echo cbHtml($lang['label']['cachedrop']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="templateContainer[cachedrop]" id="_cachedrop"<?php echo cbPart('showWhen', ['[data-parent=cachedrop]' => ['optional']]); ?>>
<?php

$cachedrop = cbSortAlphabet([
    'forced' => $lang['templateContainer']['cachedrop']['forced'],
    'optional' => $lang['templateContainer']['cachedrop']['optional'],
    'disabled' => $lang['templateContainer']['cachedrop']['disabled']
]);

foreach( $cachedrop as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->cachedrop == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( $form->cachedrop != 'optional' ) { echo ' x'; } ?>" data-parent="cachedrop">
                                    <div class="card-label"><label for="_cachedropDefault"><?php echo cbHtml($lang['label']['cachedropDefault']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="templateContainer[cachedropDefault]" id="_cachedropDefault">
<?php

$cachedropDefault = cbSortAlphabet([
    'drop' => $lang['templateContainer']['cachedrop']['drop'],
    'keep' => $lang['templateContainer']['cachedrop']['keep']
]);

foreach( $cachedropDefault as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $form->cachedropDefault == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-5<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 5 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_trash"><?php echo cbHtml($lang['label']['trash']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_trash" name="templateContainer[trash]"<?php echo cbPart('showWhen', ['[data-parent=trash]' => ['enabled']]); ?>>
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
                                        <select class="form-select form-select-fit" id="_recoverable" name="templateContainer[recoverable]">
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
