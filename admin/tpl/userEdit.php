<?php

use Cube\View\OpenTab;

$tab = new OpenTab($_SESSION[$zone]['tab'] ?? null, [1, 2, 3, ...( $form->options->withType ? [4] : [] ), ...( count($form->options->groups) > 1 ? [5] : [] )]);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub($zone, $navSub['headline'], $navSub['items']);

// Konto gehört auch zu einem anderen Mandanten: Profildaten sind nicht änderbar
$disabled = $form->options->locked ? ' disabled' : '';

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col flex-row">
                    <h1><?php echo cbHtml($h1); ?></h1>
<?php

// Status
if( $user?->verified )
{
    echo '                <span class="badge badge-'. ( $form->isActive() ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$form->isActive() ? 'active' : 'inactive']) ."</span>\n";
}

// Unbestätigt
else {
    echo '                <span class="badge badge-grey badge-pending">'. cbHtml($lang['status']['unconfirmed']) ."</span>\n";
}

?>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
        </div>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
        <div class="page-body">
            <form accept-charset="utf-8" action="<?php echo $formUrl; ?>" class="row" enctype="multipart/form-data" id="formSubmit" method="post">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="user" data-tab="1"<?php echo $tab->button(1); ?>><span><?php echo cbHtml($lang['tab']['personalData'] ); ?></span></button></li>
                                <li><button type="button" data-area="user" data-tab="2"<?php echo $tab->button(2); ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="user" data-tab="3"<?php echo $tab->button(3); ?>><span><?php echo cbHtml($lang['tab']['email']); ?></span></button></li>
<?php if( $form->options->withType ) { ?>
                                <li><button type="button" data-area="user" data-tab="4"<?php echo $tab->button(4); ?>><span><?php echo cbHtml($lang['tab']['type']); ?></span></button></li>
<?php } ?>
<?php if( count($form->options->groups) > 1 ) { ?>
                                <li><button type="button" data-area="user" data-tab="5"<?php echo $tab->button(5); ?>><span><?php echo cbHtml($lang['tab']['group']); ?></span></button></li>
<?php } ?>
                            </ul>
                        </div>
                        <div class="card-body" style="width: 50%">
                            <div class="card-fieldset _tab-1<?php echo $tab->panel(1); ?>">
<?php if( $form->options->locked ) { ?>
                                <div class="card-field">
                                    <div class="card-content">
                                        <small class="form-hint"><?php echo cbHtml($lang['user']['accountLocked']); ?></small>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_firstname"><?php echo cbHtml($lang['label']['firstname']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="user[firstname]" id="_firstname"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['firstname']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_lastname"><?php echo cbHtml($lang['label']['lastname']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="user[lastname]" id="_lastname"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['lastname']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_organization"><?php echo cbHtml($lang['label']['organization']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="user[organization]" id="_organization"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['organization']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_department"><?php echo cbHtml($lang['label']['department']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="user[department]" id="_department"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['department']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_position"><?php echo cbHtml($lang['label']['position']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="user[position]" id="_position"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['position']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_street"><?php echo cbHtml($lang['label']['street'] .' / '. $lang['label']['hnr']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row">
                                            <div class="col noBorder"><input class="form-input" type="text" name="user[street]" id="_street"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['street']); ?>"></div>
                                            <div class="col noBorder" style="width: 150px"><input class="form-input" type="text" name="user[hnr]" id="_hnr" aria-label="<?php echo cbHtml($lang['label']['hnr']); ?>"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['hnr']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_postalCode"><?php echo cbHtml($lang['label']['postalCode'] .' / '. $lang['label']['city']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row">
                                            <div class="col noBorder" style="width: 150px"><input class="form-input" type="text" name="user[postalCode]" id="_postalCode"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['postalCode']); ?>"></div>
                                            <div class="col noBorder"><input class="form-input" type="text" name="user[city]" id="_city" aria-label="<?php echo cbHtml($lang['label']['city']); ?>"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['city']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_phone"><?php echo cbHtml($lang['label']['phone']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="user[phone]" id="_phone"<?php echo $disabled; ?> value="<?php echo cbHtml($form->profile['phone']); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php echo $tab->panel(2); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_language"><?php echo cbHtml($lang['label']['language']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="user[language]" id="_language"<?php echo $disabled; ?>>
<?php

foreach( $form->options->languages as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $key == $form->profile['language'] ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_dateFormat"><?php echo cbHtml($lang['label']['dateFormat']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="user[dateFormat]" id="_dateFormat"<?php echo $disabled; ?>>
<?php

foreach( $lang['dateFormat'] as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $key == $form->profile['dateFormat'] ) {
        echo ' selected';
    }

    echo '>'. cbHtml($lang['dateFormat'][$key]) ."</option>\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_timeFormat"><?php echo cbHtml($lang['label']['timeFormat']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="user[timeFormat]" id="_timeFormat"<?php echo $disabled; ?>>
<?php

foreach( $lang['timeFormat'] as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $key == $form->profile['timeFormat'] ) {
        echo ' selected';
    }

    echo '>'. cbHtml($lang['timeFormat'][$key]) ."</option>\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_status"><?php echo cbHtml($lang['label']['status']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="user[status]" id="_status">
<?php

$status = cbSortAlphabet([
    'active' => $lang['status']['active'],
    'inactive' => $lang['status']['inactive']
]);

foreach( $status as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $key == $form->status ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_valid"><?php echo cbHtml($lang['label']['valid']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="user[valid]" id="_valid"<?php echo cbPart('showWhen', ['[data-parent=valid]' => ['limited']]); ?>>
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

    echo '>'. cbHtml($value) .'</option>'."\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label"><label for="_validFromDate"><?php echo cbHtml($lang['label']['validFrom']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div>
                                                <input class="form-input" type="date" name="user[validFrom][date]" id="_validFromDate" value="<?php echo cbHtml($form->period->from['date']); ?>">
                                            </div>
                                            <div>
                                                <input class="form-input" type="time" name="user[validFrom][time]" aria-label="<?php echo cbHtml($lang['label']['validFrom'] .': '. $lang['aria']['time']); ?>" id="_validFromTime" value="<?php echo cbHtml($form->period->from['time']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label"><label for="_validTillDate"><?php echo cbHtml($lang['label']['validTill']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div>
                                                <input class="form-input" type="date" name="user[validTill][date]" id="_validTillDate" value="<?php echo cbHtml($form->period->till['date']); ?>">
                                            </div>
                                            <div>
                                                <input class="form-input" type="time" name="user[validTill][time]" aria-label="<?php echo cbHtml($lang['label']['validTill'] .': '. $lang['aria']['time']); ?>" id="_validTillTime" value="<?php echo cbHtml($form->period->till['time']); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
<?php if( !$form->isNew && !$form->options->own ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_sendNewPassword"><?php echo cbHtml($lang['user']['sendNewPassword']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox">
                                            <label for="_sendNewPassword">
                                                <input class="form-checkbox" type="checkbox" name="user[sendNewPassword]" id="_sendNewPassword" value="1"<?php echo $form->sendNewPassword ? ' checked' : ''; ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-3<?php echo $tab->panel(3); ?>">
<?php if( $form->isNew ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_email"><?php echo cbHtml($lang['label']['email']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_email" name="user[email]" type="text" value="<?php echo cbHtml($form->email); ?>">
                                        <small class="form-hint"><?php echo cbHtml($lang['user']['emailConfirm']); ?></small>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_emailRepeat"><?php echo cbHtml($lang['label']['emailRepeat']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_emailRepeat" name="user[emailRepeat]" type="text" value="<?php echo cbHtml($form->emailRepeat); ?>">
                                    </div>
                                </div>
<?php } else { ?>
                                <div class="card-field card-field-inline">
<?php if( $user->emailPending !== null ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['currentEmail']); ?></span></div>
<?php } else { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['email']); ?></span></div>
<?php } ?>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="mailto:<?php echo cbHtml($user->email); ?>"><?php echo cbHtml($user->email); ?></a></p>
<?php if( !$user->verified ) { ?>
                                            <small class="form-hint"><?php echo cbHtml($lang['user']['emailConfirm3']); ?></small>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
<?php if( $user->emailPending !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['emailPending']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="mailto:<?php echo cbHtml($user->emailPending); ?>"><?php echo cbHtml($user->emailPending); ?></a> <?php echo cbHtml($lang['user']['verificationPending']); ?></p>
                                        </div>
<?php if( !$form->options->own && !$form->options->locked ) { ?>
                                        <div class="card-content-checkbox">
                                            <label for="_removePendingEmail">
                                                <input class="form-checkbox" type="checkbox" name="user[removePendingEmail]" id="_removePendingEmail" value="1"<?php echo $form->removePendingEmail ? ' checked' : ''; ?>>
                                                <span class="outer">
                                                    <span class="form-check-label"><?php echo cbHtml($lang['user']['removePendingEmail']); ?></span>
                                                </span>
                                            </label>
                                        </div>
<?php } ?>
                                    </div>
                                </div>
<?php } ?>
<?php if( $form->options->own ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['emailNew']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="<?php echo C_BACKEND_URL; ?>profile/?action=edit"><?php echo cbHtml($lang['user']['emailChangeProfile']); ?></a></p>
                                        </div>
                                    </div>
                                </div>
<?php } elseif( $form->options->locked ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['emailNew']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['user']['accountLocked']); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } else { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_emailNew"><?php echo cbHtml($lang['label']['emailNew']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_emailNew" name="user[emailNew]" type="text" value="<?php echo cbHtml($form->email); ?>">
<?php if( $user->verified ) { ?>
                                        <small class="form-hint"><?php echo cbHtml($lang['user']['emailChange']); ?></small>
<?php } ?>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_emailNewRepeat"><?php echo cbHtml($lang['label']['emailNewRepeat']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_emailNewRepeat" name="user[emailNewRepeat]" type="text" value="<?php echo cbHtml($form->emailRepeat); ?>">
                                    </div>
                                </div>
<?php } ?>
<?php } ?>
                            </div>
<?php if( $form->options->withType ) { ?>
                            <div class="card-fieldset _tab-4<?php echo $tab->panel(4); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_type"><?php echo cbHtml($lang['label']['role']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="user[type]" id="_type">
<?php

$usertype = [
    'admin' => $lang['user']['type']['admin'],
    'user' => $lang['user']['type']['user']
];

foreach( $usertype as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

    if( $key == $form->type ) {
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
                            </div>
<?php } ?>
<?php if( count($form->options->groups) > 1 ) { ?>
                            <div class="card-fieldset _tab-5<?php echo $tab->panel(5); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_group"><?php echo cbHtml($lang['label']['group']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="user[group]" id="_group">
<?php

foreach( $form->options->groups as $key => $value )
{
    echo '                                            <option value="'. $key .'"'. ( $key == ( $form->groupId ?? $user->groupId ) ? ' selected' : '' ) .'>';

    for( $i=0; $i < $value['depth']; $i++) {
        echo " &nbsp; &nbsp;";
    }

    if( $value['depth'] > 0 ) {
        echo ' &rdca; ';
    }

    echo cbHtml($value['title']) .'</option>'."\n";
}

unset($key);
unset($value);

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
<?php if( $user ) { ?>
                    <input type="hidden" name="id" value="<?php echo $user->id; ?>">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('edit', $user->id); ?>">
<?php } else { ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('new', $group->id); ?>">
<?php } ?>
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
