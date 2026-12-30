<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

?>
    <div class="page">
        <div class="sticky">
        <div class="page-header">
            <div class="col">
                <h1><?php echo cbHtml($h1); ?></h1>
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
        </div></div>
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
<?php

// Hinweise aus der letzten Aktion (z. B. Passwort geändert)
foreach( $notices as $notice )
{
    $success = ( $notice['type'] == 'success' );

    echo '        <ul class="page-error'. ( $success ? ' page-success' : '' ) .'">
            <li>'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/'. ( $success ? 'check.svg' : 'alert-triangle.svg' )) .'<span>'. cbHtml($notice['text']) ."</span></li>
        </ul>\n";
}
unset($notice);

?>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
<?php if( !$mustSetUp ) { ?>
                                <li><button type="button" data-area="profile" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3, 5] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['personalData'] ); ?></span></button></li>
                                <li><button type="button" data-area="profile" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="profile" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['email']); ?></span></button></li>
<?php } ?>
                                <li><button type="button" data-area="profile" data-tab="5"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 5 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['twoFactor']['title']); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3, 5] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['name']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->name($lang)); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['organization']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->profile['organization']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['department']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->profile['department']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['position']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->profile['position']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['address']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo implode('<br>', array_map('cbHtml', $user->address($lang))); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['phone']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->profile['phone']); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['language']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($languages[$user->profile['language']] ?? 'English'); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['dateFormat']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['dateFormat'][$user->dateFormat()]); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['timeFormat']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['timeFormat'][$user->timeFormat()]); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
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
                                            <small class="form-hint"><?php echo cbHtml($lang['user']['emailConfirm2']); ?></small>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
<?php include C_BACKEND_PATH .'tpl/profileTwoFactor.php'; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
