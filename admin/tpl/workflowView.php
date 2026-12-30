<?php

use Cube\Workflow\Workflow;
use Cube\Workflow\WorkflowForm;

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
            <div class="col">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php echo ( $workflow->deleted ) ? '                <span class="badge badge-lightgrey">'. cbHtml($lang['deleted']) ."</span>\n" : '' ; ?>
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
<?php if( $workflow->deleted ) { ?>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $workflow->id]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="id" value="<?php echo $workflow->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $workflow->id); ?>">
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
                                        <li><button type="button" data-area="settingsWorkflow" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                        <li><button type="button" data-area="settingsWorkflow" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['workflowStatus'] ); ?></span></button></li>
                                        <li><button type="button" data-area="settingsWorkflow" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['info'] ); ?></span></button></li>
                                    </ul>
                                </div>
                                <div class="card-body">
                                    <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array($_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' x'; } ?>">
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['name']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($workflow->name); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php if( !is_null($workflow->comment) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['comment']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($workflow->comment); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
                                    </div>
                                    <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
<?php

// Übergänge mit Modus (nicht erlaubt / direkt / mit Freigabe: Prozess)
foreach( $form->transitions as $transition => $value )
{
    if( $value === Workflow::APPROVAL )
    {
        $processId = $form->approvals[$transition] ?? null;
        $process = $form->processes[$processId ?? ''] ?? null;
        $text = cbHtml($lang['workflow']['mode']['approval']) .': ';

        if( is_null($process) ) {
            $text .= '<span class="highlight pink">'. cbHtml($lang['mdash']) .'</span>';
        } else {
            $name = cbHtml($process['name']) . ( $process['deleted'] ? ' ('. cbHtml($lang['toptab']['trash']) .')' : '' );
            $text .= $access->admin('approval', 'view') ? '<a href="'. C_BACKEND_URL .'approval/?'. cbBuildQuery(['id' => $processId]) .'">'. $name .'</a>' : $name;
        }
    }
    else {
        $text = cbHtml($lang['workflow']['mode'][array_search($value, WorkflowForm::MODES, true)]);
    }

    echo '                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label">'. cbHtml(Workflow::label($transition, $lang)) .'</span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p>'. $text .'</p>
                                                </div>
                                            </div>
                                        </div>'."\n";
}

?>
                                    </div>
                                    <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
<?php

// Verwendet in (Container, Rollen). Einträge im Papierkorb werden markiert.
if( $usage )
{
    // Je Art eine Überschrift mit Liste; Einträge verlinkt, sofern der Bereich angesehen werden darf
    $usageHtml = '';
    foreach( ['containers' => $lang['workflow']['usedContainers'], 'roles' => $lang['workflow']['usedRoles']] as $usageKey => $usageLabel )
    {
        if( empty($usage[$usageKey]) ) {
            continue;
        }

        $usageItems = [];
        foreach( $usage[$usageKey] as $usageItem )
        {
            $name = cbHtml($usageItem['name']) . ( $usageItem['deleted'] == 1 ? ' ('. cbHtml($lang['toptab']['trash']) .')' : '' );

            if( $usageKey == 'containers' ) {
                $area = ( $usageItem['type'] == 'media' ) ? 'media' : 'content';
                $url = C_BACKEND_URL . ( $area == 'media' ? 'settingsMedia' : 'settingsContent' ) .'/?'. cbBuildQuery(['id' => $usageItem['id']]);
            } else {
                $area = 'role';
                $url = C_BACKEND_URL .'role/?'. cbBuildQuery(['id' => $usageItem['id']]);
            }

            if( $access->admin($area, 'view') ) {
                $name = '<a href="'. $url .'">'. $name .'</a>';
            }

            $usageItems[] = '<li>'. $name .'</li>';
        }

        $usageHtml .= '<p>'. cbHtml($usageLabel) .'</p><ul>'. implode('', $usageItems) .'</ul>';
    }

?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['workflow']['usedIn']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <?php echo $usageHtml; ?>

                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php

foreach( ['changed', 'created'] as $event )
{
    $entry = $history[$event];

    if( is_null($entry['date']) ) {
        continue;
    }

    // Wer war es? Mit Link, wenn der Benutzer dessen Gruppe sehen darf
    $by = '';

    if( !is_null($entry['ugcId']) )
    {
        $by = cbHtml(implode($lang['nameFormat']['divider'], array_filter(array_map(fn($part) => $entry[$part] ?? null, $lang['nameFormat']['structure']), fn($part) => !is_null($part))));

        if( $entry['deleted'] == 1 ) {
            $by = '<strike>'. $by .'</strike>';
        } elseif( $access->container('group', 'view', (string)$entry['groupId']) ) {
            $by = '<a href="'. C_BACKEND_URL .'user/?'. cbBuildQuery(['id' => $entry['ugcId']]) .'">'. $by .'</a>';
        }

        $by = ' '. $lang['by'] .' '. $by;
    }

?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label'][$event]); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo date($_SESSION['dateFormat'] .', '. $timeFormat, strtotime($entry['date'])) . $by; ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php if( $canDelete ) { ?>
<?php

if( !$workflow->deleted ) {
    $lightboxAction   = 'delete';
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['workflowDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['workflow']['warning'];
} else {
    $lightboxAction   = 'deleteFinal';
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['workflowDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['workflow']['warning2'];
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
            <input type="hidden" name="id" value="<?php echo $workflow->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($lightboxAction, $workflow->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
