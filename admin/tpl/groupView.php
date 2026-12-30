<?php

use Cube\View\OpenTab;

$tab = new OpenTab($_SESSION[$zone]['tab'] ?? null, [1, 2, 3, 4, 5, 6]);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub('settings', $navSub['headline'], $navSub['items']);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php

// Sichtbarkeit
if( $group->visibility == 'hidden' ) {
    echo '                <span class="badge badge-lightgrey badge-invisible">'. cbHtml($lang['hidden']) ."</span>\n";
} elseif( $group->visibility == 'visible' ) {
    echo '                <span class="badge badge-green badge-visible">'. cbHtml($lang['visible']) ."</span>\n";
}

// Status
if( $group->deleted ) {
    echo '                <span class="badge badge-grey badge-deleted">'. cbHtml($lang['deleted']) ."</span>\n";
} else {
    echo '                <span class="badge badge-'. ( $group->isActive() ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$group->isActive() ? 'active' : 'inactive']) ."</span>\n";
}

?>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
            </div>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
<?php if( $group->deleted ) { ?>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $group->id]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="id" value="<?php echo $group->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $group->id); ?>">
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
                                <li><button type="button" data-area="settingsGroup" data-tab="1"<?php echo $tab->button(1); ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsGroup" data-tab="2"<?php echo $tab->button(2); ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="settingsGroup" data-tab="3"<?php echo $tab->button(3); ?>><span><?php echo cbHtml($lang['tab']['status'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsGroup" data-tab="4"<?php echo $tab->button(4); ?>><span><?php echo cbHtml($lang['tab']['role'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsGroup" data-tab="5"<?php echo $tab->button(5); ?>><span><?php echo cbHtml($lang['tab']['trash'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsGroup" data-tab="6"<?php echo $tab->button(6); ?>><span><?php echo cbHtml($lang['tab']['info'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php echo $tab->panel(1); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['name']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($group->name); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['comment']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($group->comment); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-2<?php echo $tab->panel(2); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['usersPerPage']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($group->itemsPerPage); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['sortBy']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['sortBy'][$group->sort ?? ''] ?? $lang['mdash']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['order']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$group->order] ); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['visibility']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-badge <?php echo ( $group->visibility == 'visible' ) ? 'green' : 'lightgrey'; ?>"><?php echo cbHtml($lang[$group->visibility]); ?></div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['parent']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
<?php if( $parent ) { ?>
                                            <p><a href="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $parent->id]); ?>"><?php echo cbHtml($parent->name); ?></a></p>
<?php } else { ?>
                                            <p><?php echo cbHtml($lang['mdash']); ?></p>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-3<?php echo $tab->panel(3); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['status']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-badge <?php echo ( $group->status == 'active' ) ? 'green' : 'lightgrey'; ?>"><?php echo cbHtml($lang['status'][$group->status]); ?></div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['valid']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$group->valid] ); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php

foreach( ['validFrom' => $group->validFrom, 'validTill' => $group->validTill] as $label => $date )
{
    if( $group->valid !== 'limited' || is_null($date) ) {
        continue;
    }

?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label'][$label]); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo date($_SESSION['dateFormat'] .', '. $timeFormat, strtotime($date)); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-4<?php echo $tab->panel(4); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['role']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php

if( !$role ) {
    echo cbHtml($lang['mdash']);
} elseif( $access->admin('role', 'view') ) {
    echo '<a href="'. C_BACKEND_URL .'role/?id='. $role->id .'">'. cbHtml($role->name) .'</a>';
} else {
    echo cbHtml($role->name);
}

?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-5<?php echo $tab->panel(5); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['trash']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$group->trash] ); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( $group->trash != 'disabled' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['recoverable']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['trash']['days'][$group->recoverable]); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-6<?php echo $tab->panel(6); ?>">
<?php

include C_BACKEND_PATH .'tpl/part/history.php';

?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['version']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($group->version); ?></p>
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

if( !$group->deleted ) {
    $lightboxAction   = 'delete';
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['groupDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['group']['warning'];
} else {
    $lightboxAction   = 'deleteFinal';
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['groupDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['group']['warning2'];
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
            <input type="hidden" name="id" value="<?php echo $group->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($lightboxAction, $group->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
