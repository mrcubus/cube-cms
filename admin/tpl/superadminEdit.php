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
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php

// Status
if( $user?->verified ) {
    echo '                <span class="badge badge-'. ( $form->isActive() ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$form->isActive() ? 'active' : 'inactive']) ."</span>\n";
}

// Unbestätigt
else {
    echo '                <span class="badge badge-grey badge-pending">'. cbHtml($lang['status']['unconfirmed']) ."</span>\n";
}

?>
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
            <form accept-charset="utf-8" action="<?php echo $formUrl; ?>" class="row" enctype="multipart/form-data" id="formSubmit" method="post">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="settingsSuperadmin" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['personalData'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsSuperadmin" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="settingsSuperadmin" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['email']); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body" style="width: 50%">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_firstname"><?php echo cbHtml($lang['label']['firstname']); ?></label></div>
                                    <div class="card-content">
                                        <input type="text" id="_firstname" class="form-input" name="superadmin[firstname]" value="<?php echo cbHtml($form->profile['firstname']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_lastname"><?php echo cbHtml($lang['label']['lastname']); ?></label></div>
                                    <div class="card-content">
                                        <input type="text" id="_lastname" class="form-input" name="superadmin[lastname]" value="<?php echo cbHtml($form->profile['lastname']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_organization"><?php echo cbHtml($lang['label']['organization']); ?></label></div>
                                    <div class="card-content">
                                        <input type="text" id="_organization" class="form-input" name="superadmin[organization]" value="<?php echo cbHtml($form->profile['organization']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_department"><?php echo cbHtml($lang['label']['department']); ?></label></div>
                                    <div class="card-content">
                                        <input type="text" id="_department" class="form-input" name="superadmin[department]" value="<?php echo cbHtml($form->profile['department']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_position"><?php echo cbHtml($lang['label']['position']); ?></label></div>
                                    <div class="card-content">
                                        <input type="text" id="_position" class="form-input" name="superadmin[position]" value="<?php echo cbHtml($form->profile['position']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_street"><?php echo cbHtml($lang['label']['street']); ?> /&nbsp;</label><label for="_hnr"><?php echo cbHtml($lang['label']['hnr']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row">
                                            <div class="col"><input class="form-input" name="superadmin[street]" id="_street" type="text" value="<?php echo cbHtml($form->profile['street'] ); ?>"></div>
                                            <div class="col" style="width: 150px"><input type="text" class="form-input" id="_hnr" name="superadmin[hnr]" value="<?php echo cbHtml($form->profile['hnr']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_postalCode"><?php echo cbHtml($lang['label']['postalCode']); ?> /&nbsp;</label><label for="_city"><?php echo cbHtml($lang['label']['city']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row">
                                            <div class="col" style="width: 150px"><input class="form-input" name="superadmin[postalCode]" id="_postalCode" type="text" value="<?php echo cbHtml($form->profile['postalCode']); ?>"></div>
                                            <div class="col"><input type="text" class="form-input" id="_city" name="superadmin[city]" value="<?php echo cbHtml($form->profile['city']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_phone"><?php echo cbHtml($lang['label']['phone'] ); ?></label></div>
                                    <div class="card-content">
                                        <input type="text" id="_phone" class="form-input" name="superadmin[phone]" value="<?php echo cbHtml($form->profile['phone']); ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || in_array( $_SESSION[$zone]['tab'], [1, 3, 4] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_language"><?php echo cbHtml($lang['label']['language'] ); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="superadmin[language]" id="_language">
<?php

foreach( $form->options->languages as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"';

    if( $form->profile['language'] == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) ."</option>\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_dateFormat"><?php echo cbHtml($lang['label']['dateFormat'] ); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_dateFormat" name="superadmin[dateFormat]">
<?php

foreach( $lang['dateFormat'] as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"';

    if( $form->profile['dateFormat'] == $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) ."</option>\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_timeFormat"><?php echo cbHtml($lang['label']['timeFormat'] ); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_timeFormat" name="superadmin[timeFormat]">
                                            <option value="12h"<?php if( $form->profile['timeFormat'] == '12h' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['timeFormat']['12h'] ); ?></option>
                                            <option value="24h"<?php if( $form->profile['timeFormat'] == '24h' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['timeFormat']['24h'] ); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_status"><?php echo cbHtml($lang['label']['status'] ); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_status" name="superadmin[status]">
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

    echo '>'. cbHtml($value) ."</option>\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_valid"><?php echo cbHtml($lang['label']['valid'] ); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_valid" name="superadmin[valid]"<?php echo cbPart('showWhen', ['[data-parent=valid]' => ['limited']]); ?>>
<?php

$valid = cbSortAlphabet([
    'limited' => $lang['limited'],
    'permanent' => $lang['permanent']
]);

foreach( $valid as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $key == ( $form->limited ? 'limited' : 'permanent' ) ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) ."</option>\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label"><label for="_validFromDate"><?php echo cbHtml($lang['label']['validFrom'] ); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div>
                                                <input class="form-input" name="superadmin[validFrom][date]" id="_validFromDate" type="date" value="<?php echo cbHtml($form->period->from['date']); ?>">
                                            </div>
                                            <div>
                                                <input class="form-input" name="superadmin[validFrom][time]" type="time" aria-label="<?php echo cbHtml($lang['label']['validFrom'] .': '. $lang['aria']['time']); ?>" value="<?php echo cbHtml($form->period->from['time']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label"><label for="_validTillDate"><?php echo $lang['label']['validTill']; ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div>
                                                <input class="form-input" name="superadmin[validTill][date]" id="_validTillDate" type="date" value="<?php echo cbHtml($form->period->till['date']); ?>">
                                            </div>
                                            <div>
                                                <input class="form-input" name="superadmin[validTill][time]" type="time" aria-label="<?php echo cbHtml($lang['label']['validTill'] .': '. $lang['aria']['time']); ?>" value="<?php echo cbHtml($form->period->till['time']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
<?php if( $user ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_sendNewPassword"><?php echo cbHtml($lang['user']['sendNewPassword']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox">
                                            <label for="_sendNewPassword">
                                                <input class="form-checkbox" type="checkbox" name="superadmin[sendNewPassword]" id="_sendNewPassword" value="1"<?php echo $form->sendNewPassword ? ' checked' : ''; ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || in_array( $_SESSION[$zone]['tab'], [1, 2, 4] ) ) { echo ' x'; } ?>">
<?php if( !$user ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_email"><?php echo cbHtml($lang['label']['email'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="superadmin[email]" id="_email" value="<?php echo cbHtml($form->email); ?>">
                                        <small class="form-hint"><?php echo cbHtml($lang['user']['emailConfirm'] ); ?></small>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_emailRepeat"><?php echo cbHtml($lang['label']['emailRepeat'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="superadmin[emailRepeat]" id="_emailRepeat" value="<?php echo cbHtml($form->emailRepeat); ?>">
                                    </div>
                                </div>
<?php } else { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><?php echo cbHtml($lang['label']['currentEmail'] ); ?></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="mailto:<?php echo cbHtml($user->email); ?>"><?php echo cbHtml($user->email); ?></a></p>
<?php if( !$user->verified ) { ?>
                                            <small class="form-hint"><?php echo cbHtml($lang['user']['emailConfirm3'] ); ?></small>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
<?php if( $user->emailPending !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><?php echo cbHtml($lang['label']['emailPending'] ); ?></div>
                                    <div class="card-content">
                                        <div class="read">
                                            <p><a href="mailto:<?php echo cbHtml($user->emailPending); ?>"><?php echo cbHtml($user->emailPending); ?></a> <?php echo cbHtml($lang['user']['verificationPending'] ); ?></p>
                                        </div>
                                        <div class="checkbox">
                                            <input type="checkbox" name="superadmin[removePendingEmail]" id="_removePendingEmail" value="1"<?php echo $form->removePendingEmail ? ' checked' : ''; ?>>
                                            <label for="_removePendingEmail"><span></span><?php echo cbHtml($lang['user']['removePendingEmail'] ); ?></label><b></b>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_emailNew"><?php echo cbHtml($lang['label']['emailNew'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="superadmin[emailNew]" id="_emailNew" value="<?php echo cbHtml($form->email); ?>">
<?php if( $user->verified ) { ?>
                                        <small class="form-hint"><?php echo cbHtml($lang['user']['emailChange']); ?></small>
<?php } ?>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_emailNewRepeat"><?php echo cbHtml($lang['label']['emailNewRepeat'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="superadmin[emailNewRepeat]" id="_emailNewRepeat" value="<?php echo cbHtml($form->emailRepeat); ?>">
                                    </div>
                                </div>
<?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $user ) { ?>
                    <input type="hidden" name="id" value="<?php echo $user->id; ?>">
<?php } ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token($user ? 'edit' : 'new', $user?->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
