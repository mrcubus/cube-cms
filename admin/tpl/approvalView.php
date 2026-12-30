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
$activeTab = ( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) ? (int)$_SESSION[$zone]['tab'] : 1;

// Eine Zeile der Lesen-Ansicht ($paragraph = false für Block-Inhalt wie Listen, die nicht in <p> stehen dürfen)
$renderRow = function( string $label, string $html, bool $paragraph = true ): void {
    echo '                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label">'. cbHtml($label) .'</span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    '. ( $paragraph ? '<p>'. $html .'</p>' : $html ) .'
                                                </div>
                                            </div>
                                        </div>'."\n";
};

// Einträge (fertiges HTML) als Zeile ausgeben, mehrere als Liste
$renderEntries = function( string $label, array $entries ) use ( $lang, $renderRow ): void {
    if( count($entries) > 1 ) {
        $renderRow($label, '<ul><li>'. implode('</li><li>', $entries) .'</li></ul>', false);
    } else {
        $renderRow($label, $entries[0] ?? cbHtml($lang['mdash']));
    }
};

// Wer war es? Mit Link, wenn der Benutzer dessen Gruppe sehen darf. $entry kommt aus ApprovalRepository::history().
$renderPerson = function( array $entry ) use ( $lang, $access ): string
{
    if( is_null($entry['ugcId']) ) {
        return '';
    }

    $by = cbHtml(implode($lang['nameFormat']['divider'], array_filter(array_map(fn($part) => $entry[$part] ?? null, $lang['nameFormat']['structure']), fn($part) => !is_null($part))));

    if( $entry['deleted'] == 1 ) {
        $by = '<strike>'. $by .'</strike>';
    } elseif( $access->container('group', 'view', (string)$entry['groupId']) ) {
        $by = '<a href="'. C_BACKEND_URL .'user/?'. cbBuildQuery(['id' => $entry['ugcId']]) .'">'. $by .'</a>';
    }

    return ' '. $lang['by'] .' '. $by;
};

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php echo $process->deleted ? '                <span class="badge badge-lightgrey">'. cbHtml($lang['deleted']) ."</span>\n" : '' ; ?>
            </div>
<?php if( !empty($buttons) ) { ?>
            <div class="col">
                <div class="buttons">
<?php echo cbButtons($buttons); echo $script ?? ''; ?>
                </div>
            </div>
<?php } ?>
        </div>
        </div>
<?php if( !empty($errors) ) { ?>
        <ul class="page-error">
<?php foreach( $errors as $error ) { ?>
            <li><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/alert-triangle.svg'); ?><span><?php echo cbHtml($error); ?></span></li>
<?php } unset($error); ?>
        </ul>
<?php } ?>
<?php if( $process->deleted ) { ?>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $process->id]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="id" value="<?php echo $process->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $process->id); ?>">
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
                                        <li><button type="button" data-area="<?php echo $zone; ?>" data-tab="1"<?php echo ( $activeTab == 1 ) ? ' class="a"' : ''; ?>><span><?php echo cbHtml($lang['tab']['general']); ?></span></button></li>
                                        <li><button type="button" data-area="<?php echo $zone; ?>" data-tab="2"<?php echo ( $activeTab == 2 ) ? ' class="a"' : ''; ?>><span><?php echo cbHtml($lang['tab']['approvalSteps']); ?></span></button></li>
                                        <li><button type="button" data-area="<?php echo $zone; ?>" data-tab="3"<?php echo ( $activeTab == 3 ) ? ' class="a"' : ''; ?>><span><?php echo cbHtml($lang['tab']['info']); ?></span></button></li>
                                    </ul>
                                </div>
                                <div class="card-body">
                                    <div class="card-fieldset _tab-1<?php echo ( $activeTab != 1 ) ? ' x' : ''; ?>">
<?php

$renderRow($lang['label']['name'], cbHtml($process->name));

if( !is_null($process->comment) ) {
    $renderRow($lang['label']['comment'], nl2br(cbHtml($process->comment)));
}

?>
                                    </div>
                                    <div class="card-fieldset _tab-2<?php echo ( $activeTab != 2 ) ? ' x' : ''; ?>">
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['tab']['approvalSteps']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-embeds">
<?php

// Eine Stufe je Block, gleiche Reihenfolge der Felder wie in der Bearbeiten-Ansicht
foreach( $form->steps as $index => $step )
{
    // Gruppen und Benutzer (inaktive markieren)
    $inactive = ' <span class="highlight pink">('. cbHtml($lang['approval']['approverInactive']) .')</span>';
    $groupNames = [];
    $userNames = [];

    foreach( $step['groups'] as $groupId )
    {
        $group = $form->options->groups[$groupId] ?? null;
        $groupName = cbHtml($group['name'] ?? '#'. $groupId);

        if( !is_null($group) && $access->admin('group', 'view') ) {
            $groupName = '<a href="'. C_BACKEND_URL .'group/?'. cbBuildQuery(['id' => $groupId]) .'">'. $groupName .'</a>';
        }

        $groupNames[] = $groupName
            . ( !empty($step['includeSubgroups']) ? ' '. cbHtml($lang['approval']['withSubgroups']) : '' )
            . ( ( is_null($group) || $group['inactive'] ) ? $inactive : '' );
    }

    foreach( $step['users'] as $userId )
    {
        $user = $form->options->users[$userId] ?? null;
        $userName = cbHtml($user['name'] ?? '#'. $userId);

        // Link zur ersten Mitgliedschaft, deren Gruppe die angemeldete Person sehen darf
        foreach( $user['memberships'] ?? [] as $userUgcId => $userGroupId )
        {
            if( $access->container('group', 'view', (string)$userGroupId) ) {
                $userName = '<a href="'. C_BACKEND_URL .'user/?'. cbBuildQuery(['id' => $userUgcId]) .'">'. $userName .'</a>';
                break;
            }
        }

        $userNames[] = $userName . ( ( is_null($user) || $user['inactive'] ) ? $inactive : '' );
    }

    // Regel
    $rule = $lang['approval']['mode'][$step['mode']];
    if( $step['mode'] == 'min' ) {
        $rule = sprintf( $lang['approval']['modeMinCount'], (int)$step['minApprovals'] );
    }

    echo '                                                    <div class="card-embed">
                                                        <div class="card-embed-controls">
                                                            <span class="approval-step-number">'. cbHtml(sprintf( $lang['approval']['stepNumber'], $index + 1 )) .'</span>
                                                        </div>
                                                        <div class="card-body">
                                                            <div class="card-fieldset">'."\n";

    $renderRow($lang['approval']['stepName'], cbHtml( !empty($step['name']) ? $step['name'] : $lang['mdash'] ));
    $renderEntries($lang['approval']['groups'], $groupNames);
    $renderEntries($lang['approval']['users'], $userNames);
    $renderRow($lang['approval']['rule'], cbHtml($rule));
    $renderRow($lang['approval']['selfApprovalLabel'], cbHtml( $step['selfApproval'] == 1 ? $lang['approval']['yes'] : $lang['approval']['no'] ));

    if( $index > 0 ) {
        $renderRow($lang['approval']['onRejectLabel'], cbHtml($lang['approval']['onReject'][$step['onReject']]));
    }

    echo '                                                            </div>
                                                        </div>
                                                    </div>'."\n";
}

?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-fieldset _tab-3<?php echo ( $activeTab != 3 ) ? ' x' : ''; ?>">
<?php

// Verwendet in (Workflows, offene Anfragen)
if( $usage )
{
    // Workflows als Liste (verlinkt, sofern Workflows angesehen werden dürfen), offene Anfragen als eigener Eintrag
    $usageItems = [];

    foreach( $usage['workflows'] ?? [] as $workflow )
    {
        $name = cbHtml($workflow['name']) . ( $workflow['deleted'] == 1 ? ' ('. cbHtml($lang['toptab']['trash']) .')' : '' );
        if( $access->admin('workflow', 'view') ) {
            $name = '<a href="'. C_BACKEND_URL .'workflow/?'. cbBuildQuery(['id' => $workflow['id']]) .'">'. $name .'</a>';
        }
        $usageItems[] = '<li>'. $name .'</li>';
    }

    if( isset($usage['openRequests']) ) {
        $usageItems[] = '<li>'. cbHtml(sprintf( $lang['approval']['openRequests'], $usage['openRequests'] )) .'</li>';
    }

    $renderRow($lang['approval']['usedIn'], '<ul>'. implode('', $usageItems) .'</ul>', false);
}

foreach( ['changed', 'created'] as $event )
{
    if( !is_null($history[$event]['date']) ) {
        $renderRow($lang['label'][$event], date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($history[$event]['date']) ) . $renderPerson($history[$event]));
    }
}

?>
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

if( !$process->deleted ) {
    $lightboxAction   = 'delete';
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['approvalDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['approval']['warning'];
} else {
    $lightboxAction   = 'deleteFinal';
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['approvalDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['approval']['warning2'];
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
            <input type="hidden" name="id" value="<?php echo $process->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($lightboxAction, $process->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
