<?php

use Cube\Approval\ApprovalForm;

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

// Aktiver Reiter
$activeTab = ( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) ? 2 : 1;

// Eine Stufe ausgeben. $key = Schlüssel im POST-Array ('__KEY__' in der Vorlage für neue Stufen).
$renderStep = function( string $key, array $step, int $number ) use ( $lang, $form ): string
{
    $k = cbHtml($key);
    $name = 'approval[steps]['. $k .']';
    $id = '_s'. $k;

    $html = '                                            <div class="card-embed approval-step" data-step="'. $k .'">
                                                <div class="card-embed-controls">
                                                    <span class="space approval-step-number">'. cbHtml(sprintf( $lang['approval']['stepNumber'], $number )) .'</span>
                                                    <button type="button" class="delete" title="'. cbHtml($lang['approval']['removeStep']) .'" aria-label="'. cbHtml($lang['approval']['removeStep']) .'" data-step-remove>'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/trash.svg') .'</button>
                                                </div>
                                                <div class="card-body">
                                                    <div class="card-fieldset">
                                                        <div class="card-field card-field-inline">
                                                            <div class="card-label"><label for="'. $id .'-name">'. cbHtml($lang['approval']['stepName']) .'</label></div>
                                                            <div class="card-content">
                                                                <input class="form-input" id="'. $id .'-name" name="'. $name .'[name]" type="text" value="'. cbHtml($step['name'] ?? '') .'" placeholder="'. cbHtml($lang['approval']['stepNamePlaceholder']) .'">
                                                            </div>
                                                        </div>
                                                        <div class="card-field card-field-inline">
                                                            <div class="card-label"><span class="label">'. cbHtml($lang['approval']['groups']) .'</span></div>
                                                            <div class="card-content">
                                                                <div class="card-content-checkbox approval-list">'."\n";

    foreach( $form->options->groups as $groupId => $group )
    {
        $checked = in_array($groupId, $step['groups'], true);

        // Nicht mehr vorhandene Gruppen nur dort zeigen, wo sie zugewiesen sind
        if( $group['missing'] && !$checked ) {
            continue;
        }

        $html .= '                                                                    <label for="'. $id .'-g'. (int)$groupId .'">
                                                                        <input class="form-checkbox" id="'. $id .'-g'. (int)$groupId .'" name="'. $name .'[groups][]" type="checkbox" value="'. (int)$groupId .'"'. ( $checked ? ' checked' : '' ) .'>
                                                                        <span class="outer"><span class="form-check-label">'. str_repeat('&nbsp;&nbsp;&nbsp;', (int)$group['depth']) . cbHtml($group['name']) . ( $group['inactive'] ? ' ('. cbHtml($lang['approval'][ $group['missing'] ? 'approverInactive' : 'inactive' ]) .')' : '' ) .'</span></span>
                                                                    </label>'."\n";
    }

    if( !$form->options->groups ) {
        $html .= '                                                                    <span class="label">'. cbHtml($lang['mdash']) ."</span>\n";
    }

    $html .= '                                                                </div>
                                                                <div class="card-content-checkbox">
                                                                    <label for="'. $id .'-sub">
                                                                        <input class="form-checkbox" id="'. $id .'-sub" name="'. $name .'[includeSubgroups]" type="checkbox" value="1"'. ( !empty($step['includeSubgroups']) ? ' checked' : '' ) .'>
                                                                        <span class="outer"><span class="form-check-label">'. cbHtml($lang['approval']['includeSubgroups']) .'</span></span>
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="card-field card-field-inline">
                                                            <div class="card-label"><span class="label">'. cbHtml($lang['approval']['users']) .'</span></div>
                                                            <div class="card-content">
                                                                <div class="card-content-checkbox approval-list">'."\n";

    foreach( $form->options->users as $userId => $user )
    {
        $checked = in_array($userId, $step['users'], true);

        // Benutzer ohne Mitgliedschaft nur dort zeigen, wo sie zugewiesen sind
        if( $user['missing'] && !$checked ) {
            continue;
        }

        $html .= '                                                                    <label for="'. $id .'-u'. (int)$userId .'">
                                                                        <input class="form-checkbox" id="'. $id .'-u'. (int)$userId .'" name="'. $name .'[users][]" type="checkbox" value="'. (int)$userId .'"'. ( $checked ? ' checked' : '' ) .'>
                                                                        <span class="outer"><span class="form-check-label">'. cbHtml($user['name']) . ( $user['inactive'] ? ' ('. cbHtml($lang['approval'][ $user['missing'] ? 'approverInactive' : 'inactive' ]) .')' : '' ) .'</span></span>
                                                                    </label>'."\n";
    }

    $mode = $step['mode'];

    $html .= '                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="card-field card-field-inline">
                                                            <div class="card-label"><label for="'. $id .'-mode">'. cbHtml($lang['approval']['rule']) .'</label></div>
                                                            <div class="card-content">
                                                                <div class="row row-short">
                                                                    <div>
                                                                        <select class="form-select form-select-fit" id="'. $id .'-mode" name="'. $name .'[mode]" data-step-mode>'."\n";

    foreach( ApprovalForm::MODES as $option ) {
        $html .= '                                                                            <option value="'. $option .'"'. ( $mode == $option ? ' selected' : '' ) .'>'. cbHtml($lang['approval']['mode'][$option]) ."</option>\n";
    }

    $html .= '                                                                        </select>
                                                                    </div>
                                                                    <div class="approval-min'. ( $mode != 'min' ? ' x' : '' ) .'">
                                                                        <input class="form-input" name="'. $name .'[minApprovals]" type="number" min="1" step="1" value="'. cbHtml((string)( $step['minApprovals'] ?? '' )) .'" aria-label="'. cbHtml($lang['approval']['minApprovals']) .'" placeholder="'. cbHtml($lang['approval']['minApprovals']) .'">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="card-field card-field-inline">
                                                            <div class="card-label"><span class="label">'. cbHtml($lang['approval']['selfApprovalLabel']) .'</span></div>
                                                            <div class="card-content">
                                                                <div class="card-content-checkbox">
                                                                    <label for="'. $id .'-self">
                                                                        <input class="form-checkbox" id="'. $id .'-self" name="'. $name .'[selfApproval]" type="checkbox" value="1"'. ( !empty($step['selfApproval']) ? ' checked' : '' ) .'>
                                                                        <span class="outer"><span class="form-check-label">'. cbHtml($lang['approval']['selfApproval']) .'</span></span>
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="card-field card-field-inline approval-onreject">
                                                            <div class="card-label"><label for="'. $id .'-reject">'. cbHtml($lang['approval']['onRejectLabel']) .'</label></div>
                                                            <div class="card-content">
                                                                <select class="form-select form-select-fit" id="'. $id .'-reject" name="'. $name .'[onReject]">'."\n";

    foreach( ApprovalForm::ON_REJECT as $option ) {
        $html .= '                                                                    <option value="'. $option .'"'. ( $step['onReject'] === $option ? ' selected' : '' ) .'>'. cbHtml($lang['approval']['onReject'][$option]) ."</option>\n";
    }

    $html .= '                                                                </select>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>'."\n";

    return $html;
};

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col">
                    <h1><?php echo cbHtml($h1); ?></h1>
                </div>
                <div class="col">
                    <div class="buttons">
<?php echo cbButtons($buttons); echo $script ?? ''; ?>
                    </div>
                </div>
            </div>
        </div>
<?php if( !empty($errors) ) { ?>
        <ul class="page-error">
<?php foreach( $errors as $error ) { ?>
            <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/alert-triangle.svg'); ?><span><?php echo cbHtml($error); ?></span></li>
<?php } unset($error); ?>
        </ul>
<?php } ?>
        <div class="page-body">
            <form action="<?php echo $formUrl; ?>" class="row" method="post" accept-charset="utf-8" enctype="multipart/form-data" id="formSubmit">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="<?php echo $zone; ?>" data-tab="1"<?php echo ( $activeTab == 1 ) ? ' class="a"' : ''; ?>><span><?php echo cbHtml($lang['tab']['general']); ?></span></button></li>
                                <li><button type="button" data-area="<?php echo $zone; ?>" data-tab="2"<?php echo ( $activeTab == 2 ) ? ' class="a"' : ''; ?>><span><?php echo cbHtml($lang['tab']['approvalSteps']); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php echo ( $activeTab != 1 ) ? ' x' : ''; ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_name" name="approval[name]" type="text" value="<?php echo cbHtml($form->name ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea name="approval[comment]" class="form-textarea" id="_comment" rows="10"><?php echo cbHtml($form->comment ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-2<?php echo ( $activeTab != 2 ) ? ' x' : ''; ?>" id="approvalSteps"<?php echo cbPart('approvalSteps', ['label' => $lang['approval']['stepNumber']]); ?>>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['tab']['approvalSteps']); ?></span></div>
                                    <div class="card-content">
<?php if( $openRequests ) { ?>
                                        <p class="approval-comment"><?php echo cbHtml(sprintf( $lang['approval']['restartHint'], $openRequests )); ?></p>
<?php } ?>
                                        <div class="card-embeds" id="approvalStepList">
<?php

foreach( $form->steps as $index => $step ) {
    echo $renderStep('s'. ( $index + 1 ), $step, $index + 1);
}

?>
                                        </div>
                                        <button type="button" class="btn btn-icon btn-blue" data-step-add><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/plus.svg') . cbHtml($lang['approval']['addStep']); ?></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $process ) { ?>
                    <input type="hidden" name="id" value="<?php echo $process->id; ?>">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('edit', $process->id); ?>">
<?php } else { ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('new'); ?>">
<?php } ?>
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
            <template id="approvalStepTemplate">
<?php echo $renderStep('__KEY__', ApprovalForm::EMPTY_STEP, 1); ?>
            </template>
        </div>
    </div>
</div>
