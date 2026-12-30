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
                    <span class="badge badge-pink badge-query"><?php echo cbHtml($lang['template']['type']['query']); ?></span>
                </div>
<?php

if( !empty($buttons) )
{
    echo '            <div class="col">
                <div class="buttons">'."\n";

    echo cbButtons($buttons) . $script;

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
    echo '            <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. ( is_array($error) ? $error['html'] : cbHtml($error) ) ."</span></li>\n";
}

?>
        </ul>
<?php } ?>
        <div class="page-body">
<?php if( $usable ) { ?>
            <form accept-charset="utf-8" action="<?php echo $formUrl; ?>" class="row" enctype="multipart/form-data" id="formSubmit" method="post">
<?php } else { ?>
            <div class="row">
<?php } ?>
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="template" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="template" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['query']); ?></span></button></li>
<?php if( count($form->folders) > 1 ) { ?>
                                <li><button type="button" data-area="template" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['templateContainer']); ?></span></button></li>
<?php } ?>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_filename"><?php echo cbHtml($lang['label']['filename'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_filename" name="template[filename]" type="text" value="<?php echo cbHtml($form->filename); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_label"><?php echo cbHtml($lang['label']['label'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_label" name="template[label]" type="text" value="<?php echo cbHtml($form->label); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment'] ); ?></label></div>
                                    <div class="card-content">
                                        <textarea name="template[comment]" class="form-textarea" id="_comment" rows="10"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
<?php if( $template && $folder->versionControl == 'optional' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_newVersion"><?php echo cbHtml($lang['label']['newVersion'] ); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox">
                                            <label for="_newVersion">
                                                <input class="form-checkbox" type="checkbox" name="template[newVersion]" id="_newVersion" value="1"<?php if( $form->newVersion ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['queryContent'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox _contentContainers">
<?php if( $containers = array_filter($form->containers, fn(array $container) => $container['type'] === 'content') ) { ?>
                                            <label for="_contentContainers">
                                                <input class="form-checkbox" data-cb="checkAll" id="_contentContainers" name="checkbox[contentContainers][]" type="checkbox" value="all">
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['field']['all']); ?></span></span>
                                            </label>
                                            <div class="all"></div>
<?php } ?>
<?php

foreach( $containers as $key => $value )
{
    echo '                                            <label';

    if( $value['depth'] > 0 ) {
        echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
    }

    echo ' for="_cb_'. $key .'">
                                                <input class="form-checkbox" type="checkbox" name="template[containers][]" value="'. $key .'" id="_cb_'. $key .'"';

    if( in_array($key, $form->selected, true) ) {
        echo ' checked';
    }

    echo '>
                                                <span class="outer"><span class="form-check-label">'. cbHtml($value['title']) .'</span></span>
                                            </label>'."\n";
}

?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['mediaContainers']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox _mediaContainers">
<?php if( $containers = array_filter($form->containers, fn(array $container) => $container['type'] === 'media') ) { ?>
                                            <label for="_mediaContainers">
                                                <input class="form-checkbox" data-cb="checkAll" id="_mediaContainers" name="checkbox[mediaContainers][]" type="checkbox" value="all">
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['field']['all']); ?></span></span>
                                            </label>
                                            <div class="all"></div>
<?php } ?>
<?php

foreach( $containers as $key => $value )
{
    echo '                                            <label';

    if( $value['depth'] > 0 ) {
        echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
    }

    echo ' for="_cb_'. $key .'">
                                                    <input class="form-checkbox" type="checkbox" name="template[containers][]" value="'. $key .'" id="_cb_'. $key .'"';

    if( in_array($key, $form->selected, true) ) {
        echo ' checked';
    }

    echo '>
                                                    <span class="outer"><span class="form-check-label">'. cbHtml($value['title']) .'</span></span>
                                                </label>'."\n";
}

?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_sort"><?php echo cbHtml($lang['label']['sortBy'] ); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="template[sort]" id="_sort">
<?php

foreach( cbSortAlphabet(array_intersect_key($lang['content'], array_flip($form::SORT_FIELDS))) as $key => $value )
{
    echo '                                                    <option value="'. $key .'"';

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
                                            <div class="card-label"><label for="_order"><?php echo cbHtml($lang['label']['order'] ); ?></label></div>
                                            <div class="card-content">
                                                <select class="form-select form-select-fit" name="template[order]" id="_order">
<?php

$order = [
    'asc' => $lang['asc'],
    'desc' => $lang['desc']
];

foreach( $order as $key => $value )
{
    echo '                                                    <option value="'. $key .'"';

    if( $form->order == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
<?php if( $template && count($form->folders) > 1 ) { ?>
                                    <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><label for="_container"><?php echo $lang['label']['templateContainer']; ?></label></div>
                                            <div class="card-content">
                                                <select class="form-select form-select-fit" name="template[container]" id="_container">
<?php

foreach( $form->folders as $key => $value )
{
    echo '                                                    <option value="'. $key .'"'. ( $key === $form->folderId ? ' selected' : '' ) .'>';

    for( $i=0; $i < $value['depth']; $i++) {
        echo " &nbsp; &nbsp;";
    }

    if( $value['depth'] > 0 ) {
        echo ' &rdca; ';
    }

    echo cbHtml($value['title']) ."</option>\n";
}

?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
<?php } ?>
                                </div>
                            </div>
                        </div>
                        <fieldset class="x">
<?php if( $template ) { ?>
                            <input type="hidden" name="id" value="<?php echo $template->id; ?>">
<?php } ?>
                            <input type="hidden" name="hash" value="<?php echo $csrf->token($param['action'], $template->id ?? $folder->id); ?>">
                            <input type="hidden" name="submitForm" value="1">
                            <button type="submit" name="submitForm" value="1"></button>
                        </fieldset>
<?php if( $usable ) { ?>
                    </form>
<?php } else { ?>
                    </div>
<?php } ?>
                </div>
            </div>
        </div>