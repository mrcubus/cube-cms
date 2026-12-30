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
                <div class="col flex-row">
                    <h1><?php echo cbHtml($h1); ?></h1>
<?php

// Status
if( $user->deleted ) {
    echo '                <span class="badge badge-black badge-deleted">'. cbHtml($lang['deleted']) ."</span>\n";
}

// Sichtbarkeit
elseif( $user->verified )
{
    echo '                <span class="badge badge-'. ( $user->isActive() ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$user->isActive() ? 'active' : 'inactive']) ."</span>\n";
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
<?php

// Hinweise aus der letzten Aktion (z. B. Einladung verschickt)
foreach( $notices as $notice )
{
    $success = ( $notice['type'] == 'success' );

    echo '        <ul class="page-error'. ( $success ? ' page-success' : '' ) .'">
            <li>'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/'. ( $success ? 'check.svg' : 'alert-triangle.svg' )) .'<span>'. cbHtml($notice['text']) ."</span></li>
        </ul>\n";
}
unset($notice);

?>
<?php if( $canInvite ) { ?>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'invite', 'id' => $user->id]); ?>" class="x" id="formInvite" method="post">
            <input name="id" type="hidden" value="<?php echo $user->id; ?>">
            <input name="hash" type="hidden" value="<?php echo $csrf->token('invite', $user->id); ?>">
            <input name="submitForm" type="hidden" value="1">
            <button type="submit"></button>
        </form>
<?php } ?>
<?php if( $canRestore ) { ?>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $user->id]); ?>" class="x" enctype="multipart/form-data" id="formRecover" method="post">
            <input name="id" type="hidden" value="<?php echo $user->id; ?>">
            <input name="hash" type="hidden" value="<?php echo $csrf->token('recover', $user->id); ?>">
            <input name="recover" type="hidden" value="1">
            <button name="recover" type="submit" value="1"></button>
        </form>
<?php } ?>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="user" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 6, 7] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['personalData']); ?></span></button></li>
                                <li><button type="button" data-area="user" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="user" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['email']); ?></span></button></li>
                                <li><button type="button" data-area="user" data-tab="4"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 4 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['type']); ?></span></button></li>
                                <li><button type="button" data-area="user" data-tab="6"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 6 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['clients']); ?></span></button></li>
                                <li><button type="button" data-area="user" data-tab="7"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 7 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['info']); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 6, 7] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['name'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($h1); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['organization'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->profile['organization']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['department'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->profile['department']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['position'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->profile['position']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['address'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo implode('<br>', array_map(cbHtml(...), $user->address($lang))); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['phone'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->profile['phone']); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['language'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($languages[$user->profile['language'] ?? 0] ?? 'English'); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['dateFormat'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['dateFormat'][$user->dateFormat()]); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['timeFormat'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['timeFormat'][$user->timeFormat()]); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['status'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-badge <?php

if( !$user->verified ) {
    echo 'grey">'. cbHtml($lang['status']['unconfirmed']);
} elseif( $user->status == 'active' ) {
    echo 'green">'. cbHtml($lang['status'][$user->status]);
} else {
    echo 'lightgrey">'. cbHtml($lang['status'][$user->status]);
}

?></div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['valid'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$user->limited ? 'limited' : 'permanent']); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( $user->limited ) { ?>
<?php if( $user->validFrom !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['validFrom'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($user->validFrom) ); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( $user->validTill !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['validTill'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($user->validTill) ); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php } ?>
                            </div>

                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
<?php if( $user->emailPending !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['currentEmail'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="mailto:<?php echo cbHtml($user->email); ?>"><?php echo cbHtml($user->email); ?></a></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['emailPending'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="mailto:<?php echo cbHtml($user->emailPending); ?>"><?php echo cbHtml($user->emailPending); ?></a> <?php echo cbHtml($lang['user']['verificationPending']); ?></p>
                                            <div class="note">
                                                <p><?php echo cbHtml($lang['user']['emailConfirm2']); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
<?php } else { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['email'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="mailto:<?php echo cbHtml($user->email); ?>"><?php echo cbHtml($user->email); ?></a></p>
<?php if( !$user->verified ) { ?>
                                            <div class="note">
                                                <p><?php echo cbHtml($lang['user']['emailConfirm3']); ?></p>
                                            </div>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>

                            <div class="card-fieldset _tab-4<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 4 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['role'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><span class="badge badge-<?php if( $user->type == 'superadmin' ) { echo 'violet badge-superadmin'; } elseif( $user->type == 'admin' ) { echo 'red badge-admin'; } else { echo 'blue badge-user'; } ?>"><?php echo cbHtml($lang['user']['type'][$user->type]); ?></span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-6<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 6 ) { echo ' x'; } ?>">
<?php

foreach( $clients as $type => $names )
{
    echo '                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label">'. cbHtml($lang['label'][$type]) .'</span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <ul class="system-list">'."\n";

    foreach( $names as $clientId => $name )
    {
        // Mandanten verwalten nur Superadmins
        echo '                                                <li>'. ( $permission['type'] == 'superadmin' ? '<a href="'. C_BACKEND_URL .'client/?id='. $clientId .'">'. cbHtml($name) .'</a>' : cbHtml($name) ) ."</li>\n";
    }

    echo "                                            </ul>
                                        </div>
                                    </div>
                                </div>\n";
}

?>
                            </div>
                            <div class="card-fieldset _tab-7<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 7 ) { echo ' x'; } ?>">

                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['id'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo $user->accountId; ?></p>
                                        </div>
                                    </div>
                                </div>


<?php if( $history['changed']['date'] !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['changed']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php

echo date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($history['changed']['date']) );

if( $history['changed']['ugcId'] !== null )
{
    echo ' '. $lang['by'];

    if( $history['changed']['deleted'] == 1 ) {
        echo ' <strike>'. cbHtml(Cube\User\User::nameOf($history['changed'], $lang)) .'</strike>';
    } else {
        echo ' <a href="'. C_BACKEND_URL .'user/?'. cbBuildQuery(['id' => $history['changed']['ugcId']]) .'">'. cbHtml(Cube\User\User::nameOf($history['changed'], $lang)) .'</a>';
    }
}

?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( $history['created']['date'] !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['created']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php

echo date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($history['created']['date']) );

if( $history['created']['ugcId'] !== null )
{
    echo ' '. $lang['by'];

    if( $history['created']['deleted'] == 1 ) {
        echo ' <strike>'. cbHtml(Cube\User\User::nameOf($history['created'], $lang)) .'</strike>';
    } else {
        echo ' <a href="'. C_BACKEND_URL .'user/?'. cbBuildQuery(['id' => $history['created']['ugcId']]) .'">'. cbHtml(Cube\User\User::nameOf($history['created'], $lang)) .'</a>';
    }
}

?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['version'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($user->version); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php

if( $canDelete ) {

if( !$user->deleted ) {
    $lightboxAction   = 'delete';
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['userDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['user']['warning'];
} else {
    $lightboxAction   = 'deleteFinal';
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['userDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['user']['warning2'];
}

?>

<div class="modal x" id="<?php echo $lightboxId; ?>">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lightboxHeadline); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <p><?php echo cbHtml($lightboxWarning); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close" data-lightbox="<?php echo $lightboxId; ?>"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formSubmit"><?php echo cbHtml($lightboxButton); ?></button></div>
            </div>
        </div>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => $lightboxAction, 'id' => $user->id]); ?>" class="x" enctype="multipart/form-data" id="formSubmit" method="post">
            <input type="hidden" name="id" value="<?php echo $user->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($lightboxAction, $user->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
<?php

// Zwei-Faktor-Anmeldung zurücksetzen (Sicherheitsabfrage)
if( $canResetTwoFactor ) {
    $id = $user->id;
    $twoFactorResetHash = $csrf->token('twoFactorReset', $id);
    $twoFactorResetUrl = $baseUrl .'?'. cbBuildQuery(['action' => 'twoFactorReset', 'id' => $id]);
    include C_BACKEND_PATH .'tpl/twoFactorReset.php';
}

?>
