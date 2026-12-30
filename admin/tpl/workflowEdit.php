<?php

use Cube\Workflow\Workflow;
use Cube\Workflow\WorkflowForm;
use Cube\View\OpenTab;

$tab = new OpenTab($_SESSION[$zone]['tab'] ?? null, [1, 2]);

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
                                        <li><button type="button" data-area="settingsWorkflow" data-tab="1"<?php echo $tab->button(1); ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                        <li><button type="button" data-area="settingsWorkflow" data-tab="2"<?php echo $tab->button(2); ?>><span><?php echo cbHtml($lang['tab']['workflowStatus'] ); ?></span></button></li>
                                    </ul>
                                </div>
                                <div class="card-body">
                                    <div class="card-fieldset _tab-1<?php echo $tab->panel(1); ?>">
                                        <div class="card-field card-field-inline">
                                            <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                            <div class="card-content">
                                                <input class="form-input" id="_name" name="workflow[name]" type="text" value="<?php echo cbHtml($form->name); ?>">
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                            <div class="card-content">
                                                <textarea name="workflow[comment]" class="form-textarea" id="_comment" rows="10"><?php echo cbHtml($form->comment); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-fieldset _tab-2<?php echo $tab->panel(2); ?>" id="workflowTransitions"<?php echo cbPart('transitionModes'); ?>>
<?php

// Auswahl je Übergang: nicht erlaubt / direkt / mit Freigabe (+ Prozess)
include_once C_BACKEND_PATH .'function/function.cbHelpLabel.php';

$selectableProcesses = $form->selectableProcesses();

// Noch kein Prozess vorhanden: Hinweis oben, „Mit Freigabe“ ist dann nicht wählbar
if( empty($selectableProcesses) )
{
    $processLink = cbHtml($lang['workflow']['noProcessesLink']);

    if( $access->admin('approval', 'new') ) {
        $processLink = '<a href="'. C_BACKEND_URL .'approval/?'. cbBuildQuery(['action' => 'new']) .'" target="_blank">'. $processLink .'</a>';
    }

    echo '                                        <div class="card-field card-field-inline"><div class="card-label"></div><div class="card-content"><p class="workflow-hint-box">'. sprintf( cbHtml($lang['workflow']['noProcesses']), $processLink ) ."</p></div></div>\n";
}

foreach( $form->transitions as $transition => $value )
{
    $processId = $form->approvals[$transition] ?? null;
    $label = Workflow::label($transition, $lang);
    $approvalAllowed = Workflow::approvalAllowed($transition);

    // Hilfetext (Info-Icon nach dem Label)
    $help = '';

    if( $transition == 'checkin' )
    {
        $help = '<p>'. cbHtml($lang['workflow']['checkinHint']) .'</p><ul>';

        foreach( array_keys(WorkflowForm::MODES) as $mode ) {
            $help .= '<li><strong>'. cbHtml($lang['workflow']['mode'][$mode]) .':</strong> '. cbHtml($lang['workflow']['checkinHelp'][$mode]) .'</li>';
        }

        $help .= '</ul><p>'. cbHtml($lang['workflow']['checkinHelp']['status']) .'</p>';
    }
    elseif( !$approvalAllowed ) {
        $help = '<p>'. cbHtml($lang['workflow']['privateApproval']) .'</p>';
    }

    echo '                                        <div class="card-field card-field-inline">
                                            <div class="card-label">'. cbHelpLabel( $lang, '<label for="_mode-'. $transition .'">'. cbHtml($label) .'</label>', $label, $help ) .'</div>
                                            <div class="card-content">
                                                <select class="form-select form-select-fit" id="_mode-'. $transition .'" name="workflow[mode]['. $transition .']" data-transition-mode>'."\n";

    foreach( WorkflowForm::MODES as $mode => $modeValue ) {
        // „Mit Freigabe“ ohne Prozess bzw. bei Übergängen nach „Privat“ nicht wählbar –
        // außer es ist bereits so gespeichert (dann sichtbar lassen, Speichern meldet den Fehler)
        $disabled = ( $mode == 'approval' && ( empty($selectableProcesses) || !$approvalAllowed ) && $value !== $modeValue );

        echo '                                                    <option value="'. $mode .'"'. ( $value === $modeValue ? ' selected' : '' ) . ( $disabled ? ' disabled' : '' ) .'>'. cbHtml($lang['workflow']['mode'][$mode]) ."</option>\n";
    }

    echo '                                                </select>
                                                <select class="form-select form-select-fit workflow-process'. ( $value !== Workflow::APPROVAL ? ' x' : '' ) .'" name="workflow[process]['. $transition .']" aria-label="'. cbHtml($lang['workflow']['process']) .'">
                                                    <option value="0">'. cbHtml($lang['workflow']['process']) ."</option>\n";

    foreach( $selectableProcesses as $id => $process ) {
        echo '                                                    <option value="'. (int)$id .'"'. ( $processId === (int)$id ? ' selected' : '' ) .'>'. cbHtml($process['name']) ."</option>\n";
    }

    echo "                                                </select>\n";

    echo '                                            </div>
                                        </div>'."\n";
}

?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <fieldset class="x">
<?php if( $workflow ) { ?>
                            <input type="hidden" name="id" value="<?php echo $workflow->id; ?>">
                            <input type="hidden" name="hash" value="<?php echo $csrf->token('edit', $workflow->id); ?>">
<?php } else { ?>
                            <input type="hidden" name="hash" value="<?php echo $csrf->token('new'); ?>">
<?php } ?>
                            <input type="hidden" name="submitForm" value="1">
                            <button type="submit" name="submitForm" value="1"></button>
                        </fieldset>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include C_BACKEND_PATH .'tpl/fieldHelpModal.php'; ?>
