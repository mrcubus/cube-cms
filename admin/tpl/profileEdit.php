<?php

use Cube\View\OpenTab;

$tab = new OpenTab($_SESSION[$zone]['tab'] ?? null, [1, 2, 3, 4, 5]);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);

?>
    <div class="page">
        <div class="sticky">
            <div class="page-header">
                <div class="col">
                    <h1><?php echo cbHtml($h1); ?></h1>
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
                                <li><button type="button" data-area="profile" data-tab="1"<?php echo $tab->button(1); ?>><span><?php echo cbHtml($lang['tab']['personalData']); ?></span></button></li>
                                <li><button type="button" data-area="profile" data-tab="2"<?php echo $tab->button(2); ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="profile" data-tab="3"<?php echo $tab->button(3); ?>><span><?php echo cbHtml($lang['tab']['email']); ?></span></button></li>
                                <li><button type="button" data-area="profile" data-tab="4"<?php echo $tab->button(4); ?>><span><?php echo cbHtml($lang['tab']['password']); ?></span></button></li>
                                <li><button type="button" data-area="profile" data-tab="5"<?php echo $tab->button(5); ?>><span><?php echo cbHtml($lang['twoFactor']['title']); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body" style="width: 50%">
                            <div class="card-fieldset _tab-1<?php echo $tab->panel(1); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_firstname"><?php echo cbHtml($lang['label']['firstname']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="profile[firstname]" id="_firstname" value="<?php echo cbHtml($form->profile['firstname']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_lastname"><?php echo cbHtml($lang['label']['lastname']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="profile[lastname]" id="_lastname" value="<?php echo cbHtml($form->profile['lastname']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_organization"><?php echo cbHtml($lang['label']['organization']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="profile[organization]" id="_organization" value="<?php echo cbHtml($form->profile['organization']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_department"><?php echo cbHtml($lang['label']['department']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="profile[department]" id="_department" value="<?php echo cbHtml($form->profile['department']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_position"><?php echo cbHtml($lang['label']['position']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="profile[position]" id="_position" value="<?php echo cbHtml($form->profile['position']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_street"><?php echo cbHtml($lang['label']['street'] .' / '. $lang['label']['hnr']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row">
                                            <div class="col noBorder"><input class="form-input" type="text" name="profile[street]" id="_street" value="<?php echo cbHtml($form->profile['street']); ?>"></div>
                                            <div class="col noBorder" style="width: 100px"><input class="form-input" type="text" name="profile[hnr]" id="_nr" aria-label="<?php echo cbHtml($lang['label']['hnr']); ?>" value="<?php echo cbHtml($form->profile['hnr']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_postalCode"><?php echo cbHtml($lang['label']['postalCode'] .' / '. $lang['label']['city']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row">
                                            <div class="col noBorder" style="width: 150px"><input class="form-input" type="text" name="profile[postalCode]" id="_postalCode" value="<?php echo cbHtml($form->profile['postalCode']); ?>"></div>
                                            <div class="col noBorder"><input class="form-input" type="text" name="profile[city]" id="_city" aria-label="<?php echo cbHtml($lang['label']['city']); ?>" value="<?php echo cbHtml($form->profile['city']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_phone"><?php echo cbHtml($lang['label']['phone']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="tel" name="profile[phone]" id="_phone" value="<?php echo cbHtml($form->profile['phone']); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php echo $tab->panel(2); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_language"><?php echo cbHtml($lang['label']['language']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="profile[language]" id="_language">
<?php

foreach( $form->options->languages as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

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
                                    <div class="card-label"><label for="_dateFormat"><?php echo cbHtml($lang['label']['dateFormat']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="profile[dateFormat]" id="_dateFormat">
<?php

foreach( $lang['dateFormat'] as $key => $value )
{
    echo '                                            <option value="'. $key .'"';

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
                                    <div class="card-label"><label for="_timeFormat"><?php echo cbHtml($lang['label']['timeFormat']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="profile[timeFormat]" id="_timeFormat">
                                            <option value="12h"<?php if( $form->profile['timeFormat'] == '12h' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['timeFormat']['12h']); ?></option>
                                            <option value="24h"<?php if( $form->profile['timeFormat'] == '24h' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['timeFormat']['24h']); ?></option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-3<?php echo $tab->panel(3); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['currentEmail']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="mailto:<?php echo cbHtml($user->email); ?>"><?php echo cbHtml($user->email); ?></a></p>
                                        </div>
                                    </div>
                                </div>
<?php if( !is_null($user->emailPending) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['emailPending']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="mailto:<?php echo cbHtml($user->emailPending); ?>"><?php echo cbHtml($user->emailPending); ?></a> <?php echo cbHtml($lang['user']['verificationPending']); ?></p>
                                        </div>
                                        <div class="card-content-checkbox">
                                            <label for="_removePendingEmail">
                                                <input class="form-checkbox" type="checkbox" name="profile[removePendingEmail]" id="_removePendingEmail" value="1"<?php if( $form->removePendingEmail ) { echo ' checked'; } ?>>
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['user']['removePendingEmail']); ?></span></span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_emailNew"><?php echo cbHtml($lang['label']['emailNew']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="profile[emailNew]" id="_emailNew" value="<?php echo cbHtml($form->email); ?>">
                                        <small class="form-hint"><?php echo cbHtml($lang['user']['emailChange']); ?></small>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_emailNewRepeat"><?php echo cbHtml($lang['label']['emailNewRepeat']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="profile[emailNewRepeat]" id="_emailNewRepeat" value="<?php echo cbHtml($form->emailRepeat); ?>">
                                    </div>
                                </div>
<?php /* autocomplete="new-password": Der Browser soll das Feld (und die E-Mail-Felder davor) nicht automatisch ausfüllen */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_emailPassword"><?php echo cbHtml($lang['label']['passwordCurrent']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="password" name="profile[emailPassword]" id="_emailPassword" value="" autocomplete="new-password">
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-4<?php echo $tab->panel(4); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_passwordCurrent"><?php echo cbHtml($lang['label']['passwordCurrent']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="password" name="profile[passwordCurrent]" id="_passwordCurrent" value="">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_passwordNew"><?php echo cbHtml($lang['label']['passwordNew']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="password" name="profile[passwordNew]" id="_passwordNew" value="" autocomplete="new-password" aria-describedby="_passwordCriteria">
<?php echo cbPasswordCriteriaList($lang, '_passwordCriteria', '_passwordNew', '_passwordNewRepeat', '                                        '); ?>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_passwordNewRepeat"><?php echo cbHtml($lang['label']['passwordNewRepeat']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="password" name="profile[passwordNewRepeat]" id="_passwordNewRepeat" value="" autocomplete="new-password">
                                    </div>
                                </div>
                            </div>

<?php /* Nur Status und Link: Einrichten hat mehrere Schritte, die sofort gelten, und gehört nicht zu diesem Formular */ ?>
                            <div class="card-fieldset _tab-5<?php echo $tab->panel(5); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['twoFactor']['status']); ?></span></div>
                                    <div class="card-content">
<?php if( $twoFactor->status !== null ) { ?>
                                        <div class="card-content-badge <?php echo $twoFactor->isOn() ? 'green' : 'lightgrey'; ?>"><?php echo cbHtml( $twoFactor->isOn() ? sprintf($lang['twoFactor']['on'], date($_SESSION['dateFormat'], strtotime($twoFactor->status['created']))) : $lang['twoFactor']['off'] ); ?></div>
<?php } ?>
                                        <div class="card-plaintext">
<?php if( $twoFactor->status === null ) { ?>
                                            <p><?php echo cbHtml($lang['user']['error'][25]); ?></p>
<?php } else { ?>
                                            <p><a href="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'twoFactor']); ?>"><?php echo cbHtml($lang['twoFactor']['button'][ $twoFactor->isOn() ? 'manage' : 'setup' ]); ?></a></p>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('edit'); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>