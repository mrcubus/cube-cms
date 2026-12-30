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

// Status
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
            <form action="<?php echo $formUrl; ?>" class="row" accept-charset="utf-8" enctype="multipart/form-data" id="formSubmit" method="post">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="settingsApi" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3, 5] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['settings'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="5"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 5 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['rightsApi'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['status'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">

                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3, 5] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="api[name]" id="_name" value="<?php echo cbHtml($form->name); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" id="_comment" name="api[comment]" rows="10" maxlength="2000"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_issuer"><?php echo cbHtml($lang['label']['apiIssuer']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="api[issuer]" id="_issuer" value="<?php echo cbHtml($form->issuer); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-5<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 5 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_groups"><?php echo cbHtml($lang['label']['groups']); ?></label></div>
                                    <div class="card-content">
<?php

if( $form->tree ) { ?>
                                        <div class="card-content-checkbox _groups">
                                            <label for="_groups">
                                                <input class="form-checkbox" data-cb="checkAll" type="checkbox" name="checkbox[groups][]" id="_groups" value="all">
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['field']['all']); ?></span></span>
                                            </label>
                                            <div class="all"></div>
<?php

foreach( $form->tree as $key => $value )
{
    echo '                                            <label';

    if( $value['depth'] > 0 ) {
        echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
    }

    echo ' for="_cb_'. $key .'">
                                                <input class="form-checkbox" type="checkbox" name="api[groups][]" value="'. $key .'" id="_cb_'. $key .'"';

    if( in_array($key, $form->groupIds, true) ) {
        echo ' checked';
    }

    echo '>
                                                <span class="outer"><span class="form-check-label">'. cbHtml($value['name']) .'</span></span>
                                            </label>'."\n";
}

?>
                                        </div>
                                    </div>
<?php } else { ?>
                                    <div class="card-plaintext">
                                        <p><?php echo cbHtml($lang['apiNoGroups']); ?></p>
                                    </div>
<?php } ?>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_status"><?php echo cbHtml($lang['label']['status']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_status" name="api[status]">
<?php

$status = cbSortAlphabet([
    'active' => $lang['status']['active'],
    'inactive' => $lang['status']['inactive']
]);

foreach( $status as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"';

    if( $form->status === $key ) {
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
                                        <select class="form-select form-select-fit" id="_valid" name="api[valid]"<?php echo cbPart('showWhen', ['[data-parent=valid]' => ['limited']]); ?>>
<?php

$valid = cbSortAlphabet([
    'limited' => $lang['limited'],
    'permanent' => $lang['permanent']
]);

foreach( $valid as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"';

    if( ( $form->limited ? 'limited' : 'permanent' ) === $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label required"><label for="_validFromDate"><?php echo cbHtml($lang['label']['validFrom']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div><input class="form-input" id="_validFromDate" name="api[validFrom][date]" type="date" value="<?php echo cbHtml($form->period->from['date']); ?>"></div>
                                            <div><input class="form-input" id="_validFromTime" aria-label="<?php echo cbHtml($lang['label']['validFrom'] .': '. $lang['aria']['time']); ?>" name="api[validFrom][time]" type="time" value="<?php echo cbHtml($form->period->from['time']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label required"><label for="_validTillDate"><?php echo cbHtml($lang['label']['validTill']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div><input class="form-input" id="_validTillDate" name="api[validTill][date]" type="date" value="<?php echo cbHtml($form->period->till['date']); ?>"></div>
                                            <div><input class="form-input" id="_validTillTime" aria-label="<?php echo cbHtml($lang['label']['validTill'] .': '. $lang['aria']['time']); ?>" name="api[validTill][time]" type="time" value="<?php echo cbHtml($form->period->till['time']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $api ) { ?>
                    <input type="hidden" name="id" value="<?php echo $api->id; ?>">
<?php } ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token($api ? 'edit' : 'new', $api?->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
