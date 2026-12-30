<?php

use Cube\Access\Rights;
use Cube\Role\RoleForm;

// Tabs: 1 = Allgemein, 2 bis 6 = Bereiche mit Containern, 7 = Verwaltung
$tabs = ['general', ...array_map(fn($area) => 'rights'. ucfirst($area), Rights::AREAS), 'rightsAdministration'];
$activeTab = (int)( $_SESSION[$zone]['tab'] ?? 1 );
$activeTab = isset($tabs[$activeTab - 1]) ? $activeTab : 1;

// Überschriften der Spalten, zugleich der Name im HTML (js/cb/checkRights.js schaltet damit ganze Spalten um)
$columns = ['view' => 'View', 'edit' => 'Edit', 'delete' => 'Delete', 'deleteOwn' => 'DeleteOwn', 'new' => 'New', 'searchLocal' => 'Search'];

// Workflows darf nur zuordnen, wer Workflows bearbeiten darf
$workflowDisabled = cbHasAdminPermission($permission, 'workflow', 'edit') ? '' : ' disabled';

?>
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
                    </div>
<?php

if( !empty($buttons) )
{
    echo '                    <div class="col">
                        <div class="buttons">'."\n";

    if( !empty($buttons) )
    {
        echo cbButtons($buttons);

        if( isset($script) ) {
            echo $script;
        }
    }

    echo "                        </div>
                    </div>\n";
}

?>
            </div>
        </div>
<?php if( isset($errors) && !empty($errors) ) { ?>
                <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '                    <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. cbHtml($error) ."</span></li>\n";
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
<?php foreach( $tabs as $i => $tab ) { ?>
                                        <li><button type="button" data-area="settingsRole" data-tab="<?php echo $i + 1; ?>"<?php echo $activeTab === $i + 1 ? ' class="a"' : ''; ?>><span><?php echo cbHtml($lang['tab'][$tab]); ?></span></button></li>
<?php } ?>
                                    </ul>
                                </div>
                                <div class="card-body">
                                    <div class="card-fieldset _tab-1<?php echo $activeTab === 1 ? '' : ' x'; ?>">
                                        <div class="card-field card-field-inline">
                                            <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                            <div class="card-content">
                                                <input class="form-input" type="text" name="role[name]" id="_name" value="<?php echo cbHtml($form->name); ?>">
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                            <div class="card-content">
                                                <textarea class="form-textarea" id="_comment" name="role[comment]" rows="10"><?php echo cbHtml($form->comment); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
<?php foreach( Rights::AREAS as $i => $area ) { ?>
                                    <div class="card-fieldset _tab-<?php echo $i + 2; ?><?php echo $activeTab === $i + 2 ? '' : ' x'; ?>">
<?php if( $form->options->containers[$area] ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><label for="_<?php echo $area; ?>SearchGlobal"><?php echo cbHtml($lang['label'][$area .'SearchGlobal']); ?></label></div>
                                            <div class="card-content">
                                                <div class="card-content-checkbox">
                                                    <label for="_<?php echo $area; ?>SearchGlobal">
                                                        <input class="form-checkbox" id="_<?php echo $area; ?>SearchGlobal" name="role[<?php echo $area; ?>][searchGlobal]" type="checkbox" value="1"<?php echo $form->rights->searchGlobal($area) ? ' checked' : ''; ?>>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-fieldset">
                                            <div class="card-rights card-rights-role"<?php echo cbPart('checkRights'); ?>>
                                                <table>
                                                    <tr>
                                                        <th class="first"></th>
<?php foreach( $columns as $right => $column ) { ?>
                                                        <th<?php echo $right === 'searchLocal' && !in_array($area, RoleForm::WORKFLOW_AREAS) ? ' class="last"' : ''; ?>><label for="<?php echo $area . $column; ?>"><?php echo cbHtml($lang['label']['rights'. $column]); ?></label><input class="_column" id="<?php echo $area . $column; ?>" type="checkbox" hidden></th>
<?php } ?>
<?php if( in_array($area, RoleForm::WORKFLOW_AREAS) ) { ?>
                                                        <th class="last"><?php echo cbHtml($lang['label']['rightsWorkflow']); ?></th>
<?php } ?>
                                                    </tr>
<?php foreach( $form->options->containers[$area] as $containerId => $container ) { ?>
                                                    <tr class="_<?php echo $area . $containerId; ?>">
                                                        <td<?php if( $container['depth'] > 0 ) { ?> class="parent" style="padding-left: <?php echo $container['depth'] * 30 + 10; ?>px"><span class="root2" style="left: <?php echo $container['depth'] * 30 - 15; ?>px"></span<?php } ?>><label for="_<?php echo $area . $containerId; ?>"><?php echo cbHtml($container['title']); ?></label><input type="checkbox" class="_row" id="_<?php echo $area . $containerId; ?>" hidden></td>
<?php foreach( $columns as $right => $column ) { ?>
                                                        <td><input class="form-checkbox" aria-label="<?php echo cbHtml($container['title'] .': '. $lang['label']['rights'. $column]); ?>" data-column="<?php echo $area . $column; ?>" type="checkbox" name="role[<?php echo $area; ?>][<?php echo $right; ?>][]" id="_<?php echo Rights::column($area, $right) .'-'. $containerId; ?>" value="<?php echo $containerId; ?>"<?php echo $form->rights->container($area, $right, $containerId) ? ' checked' : ''; ?>></td>
<?php } ?>
<?php if( in_array($area, RoleForm::WORKFLOW_AREAS) ) { ?>
                                                        <td>
                                                            <select class="form-select" aria-label="<?php echo cbHtml($container['title'] .': '. $lang['label']['rightsWorkflow']); ?>" name="role[<?php echo $area; ?>][workflow][<?php echo $containerId; ?>]"<?php echo $workflowDisabled; ?>>
<?php foreach( [0 => $lang['role']['workflowDefault']] + $form->options->workflows as $workflowId => $name ) { ?>
                                                                <option value="<?php echo $workflowId; ?>"<?php echo ( $form->assignments[$containerId] ?? null ) == $workflowId && isset($form->assignments[$containerId]) ? ' selected' : ''; ?>><?php echo cbHtml($name); ?></option>
<?php } ?>
                                                            </select>
                                                        </td>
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
                                                    <label for="_<?php echo Rights::adminColumn($area, $action); ?>">
                                                        <input class="form-checkbox" id="_<?php echo Rights::adminColumn($area, $action); ?>" name="role[admin][<?php echo $area; ?>][<?php echo $action; ?>]" type="checkbox" value="1"<?php echo $form->rights->admin($area, $action) ? ' checked' : ''; ?>>
                                                        <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['label']['rights'. ucfirst($action)]); ?></span></span>
                                                    </label>
<?php } ?>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <fieldset class="x">
<?php if( $role ) { ?>
                            <input type="hidden" name="id" value="<?php echo $role->id; ?>">
<?php } ?>
                            <input type="hidden" name="hash" value="<?php echo $csrf->token($role ? 'edit' : 'new', $role?->id); ?>">
                            <input type="hidden" name="submitForm" value="1">
                            <button type="submit" name="submitForm" value="1"></button>
                        </fieldset>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
