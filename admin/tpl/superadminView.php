<?php

use Cube\View\OpenTab;

$tab = new OpenTab($_SESSION[$zone]['tab'] ?? null, [1, 2, 3, 4]);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub('settings', $navSub['headline'], $navSub['items']);

?>
    <div class="page">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php

// Status
if( $user->deleted ) {
    echo '                <span class="badge badge-grey badge-deleted">'. cbHtml($lang['deleted']) ."</span>\n";
}

elseif( $user->verified ) {
    echo '                <span class="badge badge-'. ( $user->isActive() ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$user->isActive() ? 'active' : 'inactive']) ."</span>\n";
}

// Unbestätigt
else {
    echo '                <span class="badge badge-grey badge-pending">'. cbHtml($lang['status']['unconfirmed']) ."</span>\n";
}

?>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
<?php include C_BACKEND_PATH .'tpl/part/notices.php'; ?>
<?php if( $canInvite ) { ?>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $user->id]); ?>" method="post" accept-charset="utf-8" class="x" id="formInvite">
            <input type="hidden" name="id" value="<?php echo $user->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('invite', $user->id); ?>">
            <input type="hidden" name="invite" value="1">
            <button type="submit"></button>
        </form>
<?php } ?>
<?php if( $canRestore ) { ?>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $user->id]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="id" value="<?php echo $user->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $user->id); ?>">
            <input type="hidden" name="recover" value="1">
            <button type="submit" name="recover" value="1"></button>
        </form>
<?php } ?>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="settingsSuperadmin" data-tab="1"<?php echo $tab->button(1); ?>><span><?php echo cbHtml($lang['tab']['personalData'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsSuperadmin" data-tab="2"<?php echo $tab->button(2); ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="settingsSuperadmin" data-tab="3"<?php echo $tab->button(3); ?>><span><?php echo cbHtml($lang['tab']['email']); ?></span></button></li>
                                <li><button type="button" data-area="settingsSuperadmin" data-tab="4"<?php echo $tab->button(4); ?>><span><?php echo cbHtml($lang['tab']['info'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php echo $tab->panel(1); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['name']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($h1); ?></p>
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
                                            <p><?php echo implode('<br>', array_map(cbHtml(...), $user->address($lang))); ?></p>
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

                            <div class="card-fieldset _tab-2<?php echo $tab->panel(2); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['language']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($languages[$user->profile['language'] ?? 0] ?? 'English'); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['dateFormat']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['dateFormat'][$user->dateFormat()] ); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['timeFormat']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo $lang['timeFormat'][$user->timeFormat()]; ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( $user->id !== (int)$permission['ugcId'] ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['status']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-badge <?php

if( !$user->verified ) {
    echo 'grey">'. cbHtml($lang['status']['unconfirmed']);
} else {
    echo ( $user->status === 'active' ? 'lightgreen' : 'lightgrey' ) .'">'. cbHtml($lang['status'][$user->status]);
}

?></div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['valid']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$user->limited ? 'limited' : 'permanent'] ); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( $user->limited ) { ?>
<?php if( $user->validFrom !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['validFrom']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($user->validFrom) ); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( $user->validTill !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['validTill']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($user->validTill) ); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php } ?>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-3<?php echo $tab->panel(3); ?>">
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
                                            <p><a href="mailto:<?php echo cbHtml($user->emailPending); ?>"><?php echo cbHtml($user->emailPending); ?></a> <?php echo cbHtml($lang['user']['verificationPending'] ); ?></p>
                                            <small class="form-hint"><?php echo cbHtml($lang['user']['emailConfirm2'] ); ?></small>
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
                                            <small class="form-hint"><?php echo cbHtml($lang['user']['emailConfirm3'] ); ?></small>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-4<?php echo $tab->panel(4); ?>">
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
        echo ' <a href="'. C_BACKEND_URL .'superadmin/?'. cbBuildQuery(['id' => $history['changed']['ugcId']]) .'">'. cbHtml(Cube\User\User::nameOf($history['changed'], $lang)) .'</a>';
    }
}

?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( $history['created']['date'] !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['created'] ); ?></span></div>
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
        echo ' <a href="'. C_BACKEND_URL .'superadmin/?'. cbBuildQuery(['id' => $history['created']['ugcId']]) .'">'. cbHtml(Cube\User\User::nameOf($history['created'], $lang)) .'</a>';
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
<?php if( $canDelete ) { ?>
<?php

if( !$user->deleted ) {
    $lightboxAction   = 'delete';
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['superadminDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['user']['warning'];
} else {
    $lightboxAction   = 'deleteFinal';
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['superadminDeleteFinal'];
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
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => $lightboxAction]); ?>" class="x" enctype="multipart/form-data" id="formSubmit" method="post">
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
    $twoFactorResetUrl = $baseUrl .'?'. cbBuildQuery(['id' => $id]);
    include C_BACKEND_PATH .'tpl/twoFactorReset.php';
}

?>
