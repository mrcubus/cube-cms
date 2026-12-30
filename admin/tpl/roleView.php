<?php

use Cube\Access\Rights;
use Cube\Role\RoleForm;

// Tabs: 1 = Allgemein, 2 bis 6 = Bereiche mit Containern, 7 = Verwaltung, 8 = Gruppen mit dieser Rolle, 9 = Info
$tabs = [1 => 'general', ...array_map(fn($area) => 'rights'. ucfirst($area), Rights::AREAS), 'rightsAdministration', 'relations', 'info'];

if( empty($groups) ) {
    unset($tabs[8]);
}

$activeTab = (int)( $_SESSION[$zone]['tab'] ?? 1 );
$activeTab = isset($tabs[$activeTab]) ? $activeTab : 1;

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
<?php echo ( $role->deleted ) ? '                <span class="badge badge-grey">'. cbHtml($lang['deleted']) ."</span>\n" : '' ; ?>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
        </div>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
<?php if( $role->deleted ) { ?>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $role->id]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="id" value="<?php echo $role->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $role->id); ?>">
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
<?php foreach( $tabs as $i => $tab ) { ?>
                                <li><button type="button" data-area="settingsRole" data-tab="<?php echo $i; ?>"<?php echo $activeTab === $i ? ' class="a"' : ''; ?>><span><?php echo cbHtml($lang['tab'][$tab]); ?></span></button></li>
<?php } ?>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php echo $activeTab === 1 ? '' : ' x'; ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['name']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($role->name); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( !is_null($role->comment) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['comment']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($role->comment); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
<?php foreach( Rights::AREAS as $i => $area ) { ?>
                            <div class="card-fieldset _tab-<?php echo $i + 2; ?><?php echo $activeTab === $i + 2 ? '' : ' x'; ?>">
<?php if( $form->options->containers[$area] ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label'][$area .'SearchGlobal']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox">
                                            <span class="label">
                                                <span class="checkbox-read<?php echo $form->rights->searchGlobal($area) ? ' checked' : ''; ?>"></span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-fieldset">
                                    <div class="card-rights card-rights-role">
                                        <table>
                                            <tr>
                                                <th class="first"></th>
<?php foreach( Rights::RIGHTS as $right ) { ?>
                                                <th<?php echo $right === 'searchLocal' && !in_array($area, RoleForm::WORKFLOW_AREAS) ? ' class="last"' : ''; ?>><?php echo cbHtml($lang['label'][$right === 'searchLocal' ? 'rightsSearch' : 'rights'. ucfirst($right)]); ?></th>
<?php } ?>
<?php if( in_array($area, RoleForm::WORKFLOW_AREAS) ) { ?>
                                                <th class="last"><?php echo cbHtml($lang['label']['rightsWorkflow']); ?></th>
<?php } ?>
                                            </tr>
<?php foreach( $form->options->containers[$area] as $containerId => $container ) { ?>
                                            <tr>
                                                <td<?php if( $container['depth'] > 0 ) { ?> class="parent" style="padding-left: <?php echo $container['depth'] * 30 + 10; ?>px"><span class="root2" style="left: <?php echo $container['depth'] * 30 - 15; ?>px"></span<?php } ?>><?php echo cbHtml($container['title']); ?></td>
<?php foreach( Rights::RIGHTS as $right ) { ?>
                                                <td class="<?php echo $form->rights->container($area, $right, $containerId) ? 'true' : 'false'; ?>"><span></span></td>
<?php } ?>
<?php if( in_array($area, RoleForm::WORKFLOW_AREAS) ) { ?>
                                                <td><?php if( isset($form->assignments[$containerId]) ) { ?><a href="<?php echo C_BACKEND_URL .'workflow?'. cbBuildQuery(['id' => $form->assignments[$containerId]]); ?>"><?php echo cbHtml($form->options->workflows[$form->assignments[$containerId]] ?? ''); ?></a><?php } ?></td>
<?php } ?>
                                            </tr>
<?php } ?>
                                        </table>
                                    </div>
                                </div>
<?php } else { ?>
                                <div class="card-field">
                                    <div class="card-static">
                                        <p><?php echo cbHtml($lang['role'][$area === 'group' ? 'noGroup' : 'no'. ucfirst($area) .'Container']); ?></p>
                                    </div>
                                </div>
<?php } ?>
                            </div>
<?php } ?>
                            <div class="card-fieldset _tab-7<?php echo $activeTab === 7 ? '' : ' x'; ?>">
<?php foreach( Rights::ADMIN_AREAS as $area ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['rights'. ucfirst($area)]); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox">
<?php foreach( Rights::ADMIN_ACTIONS as $action ) { ?>
                                            <span class="label">
                                                <span class="checkbox-read<?php echo $form->rights->admin($area, $action) ? ' checked' : ''; ?>"></span>
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['label']['rights'. ucfirst($action)]); ?></span></span>
                                            </span>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
<?php if( !empty($groups) ) { ?>
                            <div class="card-fieldset _tab-8<?php echo $activeTab === 8 ? '' : ' x'; ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo ( count( $groups ) > 1 ) ? cbHtml($lang['label']['groups'] ) : cbHtml($lang['label']['group'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext"><?php

// Eine Gruppe vorhanden
if( count( $groups ) == 1 ) {
    echo '<p><a href="'. C_BACKEND_URL .'group/?'. cbBuildQuery(['id' => key($groups)]) .'">'. cbHtml($groups[key($groups)]) .'</a></p>';
}

// Mehrere Gruppen vorhanden
else
{
    echo "\n                                    <ul>\n";

    foreach( $groups as $key => $value ) {
        echo '                                        <li><a href="'. C_BACKEND_URL .'group/?'. cbBuildQuery(['id' => $key]) .'">'. cbHtml($value) ."</a></li>\n";
    }

    unset($key);
    unset($value);

    echo "                                    </ul>\n";
}

?></div>
                                    </div>
                                </div>
                            </div>
<?php } ?>
                            <div class="card-fieldset _tab-9<?php echo $activeTab === 9 ? '' : ' x'; ?>">
<?php

include C_BACKEND_PATH .'tpl/part/history.php';

?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['version']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext"><p><?php echo cbHtml($role->version); ?></p></div>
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

if( !$role->deleted ) {
    $lightboxAction   = 'delete';
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['roleDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['role']['warning'];
} else {
    $lightboxAction   = 'deleteFinal';
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['roleDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['role']['warning2'];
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
            <input type="hidden" name="id" value="<?php echo $role->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($lightboxAction, $role->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
