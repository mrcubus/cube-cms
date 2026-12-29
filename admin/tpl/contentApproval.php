<?php

/* Auschecken/Freigabe: Hinweis, Entscheidung und Verlauf in der Lesen-Ansicht eines Beitrags */

// Erwartet: $post, $area, $checkout (Post\Checkout), $panel (Post\CheckoutPanel), $canEdit, $canUnlock,
// $comment (nach einem Fehler: eingegebener Kommentar)

if( $post->deleted ) {
    return;
}

// Versteckte Formulare für die Buttons im Seitenkopf bzw. im Hinweis
$approvalForm = function( string $id, string $action ) use ( $baseUrl, $post, $csrf ): string {
    return '                <form action="'. $baseUrl .'?'. cbBuildQuery(['id' => $post->id]) .'" method="post" accept-charset="utf-8" class="x" id="'. $id .'">
                    <input type="hidden" name="id" value="'. $post->id .'">
                    <input type="hidden" name="hash" value="'. $csrf->token('approval', $post->id) .'">
                    <input type="hidden" name="approvalAction" value="'. $action .'">
                    <button type="submit"></button>
                </form>'."\n";
};

$approvalDate = function( ?string $value ): string {
    return is_null($value) ? '' : date( 'd.m.Y H:i', strtotime($value) );
};

echo $approvalForm('formApprovalCheckout', 'checkout');
echo $approvalForm('formApprovalCheckin', 'checkin');
echo $approvalForm('formApprovalDiscard', 'discard');
echo $approvalForm('formApprovalWithdraw', 'withdraw');
echo $approvalForm('formApprovalUnlock', 'unlock');

// Hinweis, warum „Auschecken“ bzw. „Einchecken“ fehlt
$checkinBlocked = ( $area->requiresCheckout && $canEdit && !$checkout->canCheckIn && ( !$checkout->copy || $checkout->isEditing() ) );

if( !$checkout->copy && !$checkout->request && !$checkinBlocked && !$panel->returned ) {
    return;
}

?>
                <div class="approval-box">
<?php

// Zur Überarbeitung zurückgegeben: Wer, wann und warum
if( $panel->returned )
{
    echo '                    <p><strong>'. cbHtml($lang['approval']['returnedTitle']) .'</strong> '. cbHtml( sprintf( $lang['approval']['returnedText'], ( $panel->returned['name'] !== '' ? $panel->returned['name'] : $lang['mdash'] ), $approvalDate($panel->returned['created']) ) ) ."</p>\n";

    if( !is_null($panel->returned['comment']) ) {
        echo '                    <p class="approval-comment">'. nl2br( cbHtml($panel->returned['comment']), false ) ."</p>\n";
    }
}

// Arbeitskopie in Bearbeitung
if( $checkout->copy && $checkout->copy['status'] == 'open' )
{
    if( $checkout->isOwn ) {
        echo '                    <p><strong>'. cbHtml($lang['checkout']['ownTitle']) .'</strong> '. cbHtml($lang['checkout']['ownText']) ."</p>\n";

        if( is_null($checkout->copy['data']) ) {
            echo '                    <p>'. cbHtml($lang['checkout']['noChanges']) ."</p>\n";
        } else {
            echo '                    <p>'. cbHtml( sprintf( $lang['checkout']['lastSaved'], $approvalDate($checkout->copy['changed'] ?? $checkout->copy['checkedOut']) ) ) ."</p>\n";
        }
    } else {
        echo '                    <p><strong>'. cbHtml($lang['checkout']['lockedTitle']) .'</strong> '. cbHtml( sprintf( $lang['checkout']['lockedText'], ( $checkout->copy['name'] !== '' ? $checkout->copy['name'] : $lang['mdash'] ), $approvalDate($checkout->copy['checkedOut']) ) ) ."</p>\n";
    }
}

// Einchecken laut Workflow nicht erlaubt
if( $checkinBlocked ) {
    echo '                    <p><strong>'. cbHtml($lang['checkout']['noCheckinTitle']) .'</strong> '. cbHtml( $checkout->copy ? $lang['checkout']['noCheckinOwn'] : $lang['checkout']['noCheckinText'] ) ."</p>\n";
}

// Geänderte Felder der Arbeitskopie (Links springen zum Feld, siehe js/page/tabs.js)
$changeSummary = '';

if( $panel->changes !== null )
{
    if( empty($panel->changes) ) {
        $changeSummary = '                    <p>'. cbHtml($lang['checkout']['change']['none']) ."</p>\n";
    }
    else
    {
        $changeLinks = [];
        foreach( $panel->changes as $changeFieldId => $change ) {
            $changeLinks[] = '<a href="#change-'. (int)$changeFieldId .'" data-change-link'. ( isset($change['excludedBy']) || ( $change['take'] ?? true ) === false ? ' class="excluded"' : '' ) .'>'. cbHtml($area->fields['view'][$changeFieldId]['label']) .'</a>';
        }

        $changeSummary = '                    <p class="approval-changes"><strong>'. cbHtml( count($changeLinks) == 1 ? $lang['checkout']['change']['countOne'] : sprintf( $lang['checkout']['change']['countMany'], count($changeLinks) ) ) .'</strong> '. implode(' · ', $changeLinks) ."</p>\n";

        // Auswahl beim eigenen Einchecken bzw. beim Zustimmen (Zähler und Rückfrage: js/cb/changeTake.js)
        $changeTakes = array_column($panel->changes, 'take');
        $changeLocked = count( array_column($panel->changes, 'excludedBy') );

        if( !empty($changeTakes) || $changeLocked > 0 )
        {
            $changeCount = $checkout->request ? $lang['checkout']['change']['approveCount'] : $lang['checkout']['change']['takeCount'];
            $changeConfirm = $checkout->request ? $lang['checkout']['change']['approveConfirm'] : $lang['checkout']['change']['takeConfirm'];
            $changeMax = count($panel->changes) - $changeLocked;

            $changeSummary .= '                    <p class="approval-take"'. cbPart('changeTake', ['max' => $changeMax, 'total' => count($panel->changes), 'text' => $changeCount, 'confirm' => $changeConfirm]) .'>'. cbHtml( sprintf( $changeCount, $changeMax - count(array_keys($changeTakes, false, true)), count($panel->changes) ) ) ."</p>\n";
        }
    }
}

// Beitrag inzwischen geändert (oder Stand unbekannt): Einchecken würde fremde Änderungen überschreiben
if( $panel->conflict )
{
    $conflictType = $panel->conflict['unknown'] ? 'unknown' : 'changed';

    $conflictNotice = '                    <p class="approval-comment"><strong>'. cbHtml($lang['checkout']['conflict'][$conflictType .'Title']) .'</strong> '. cbHtml($lang['checkout']['conflict'][$conflictType .'Text']);

    if( !empty($panel->conflict['date']) ) {
        $conflictNotice .= ' '. cbHtml( sprintf( $lang['checkout']['conflict']['changedBy'], $approvalDate($panel->conflict['date']), $panel->conflict['name'] ?? $lang['mdash'] ) );
    }

    $changeSummary = $conflictNotice .' '. cbHtml($lang['checkout']['conflict']['hint']) ."</p>\n". $changeSummary;

    // Beim Freigeben ersetzt „Trotzdem freigeben“ den Button „Zustimmen“ (siehe unten)
    if( !$checkout->request && $panel->conflict['accept'] ) {
        $changeSummary .= '                    <div class="buttons"><button type="submit" form="formApprovalCheckin" name="stateAccept" value="'. cbHtml($panel->conflict['state']) .'" class="btn btn-red">'. cbHtml($lang['checkout']['button']['checkinAnyway']) ."</button></div>\n";
    }
}

if( !$checkout->request ) {
    echo $changeSummary;
}

// Sperre aufheben: steht neben den Entscheidungs-Buttons, sonst in einer eigenen Zeile am Ende
$unlockButton = '';

if( $canUnlock && ( ( $checkout->copy && !$checkout->isOwn ) || ( $checkout->request && !$checkout->isRequester ) ) ) {
    $unlockButton = '<button type="submit" form="formApprovalUnlock" class="btn btn-blue approval-unlock"'. cbPart('confirm', ['text' => $lang['approval']['unlockConfirm']]) .'>'. cbHtml($lang['approval']['button']['unlock']) .'</button>';
}

// Zurückziehen (eigene Anfrage): steht an derselben Stelle wie „Sperre aufheben“
$withdrawButton = '';

if( $checkout->request && $checkout->isRequester ) {
    $withdrawButton = '<button type="submit" form="formApprovalWithdraw" class="btn btn-blue approval-unlock">'. cbHtml($lang['approval']['button']['withdraw']) .'</button>';
}

// Offene Freigabe-Anfrage
if( $checkout->request )
{
    $stepCount = $checkout->approval['stepCount'] ?? 0;
    $stepName = $checkout->approval['step']['name'] ?? null;

    echo '                    <p><strong>'. cbHtml($lang['approval']['requestTitle']) .'</strong> '. cbHtml( sprintf( $lang['approval']['requestText'], ( $checkout->request['requestedByName'] !== '' ? $checkout->request['requestedByName'] : $lang['mdash'] ), $approvalDate($checkout->request['requested']) ) ) ."</p>\n";

    // Nur anzeigen, was für die angemeldete Person in diesem Fall wichtig ist
    $approvalFacts = [];

    if( $stepCount > 1 ) {
        $approvalFacts[] = cbHtml( sprintf( $lang['approval']['stepOf'], (int)$checkout->request['stepNumber'], $stepCount ) ) . ( !empty($stepName) ? ' – '. cbHtml($stepName) : '' );
    }

    // Wer die geänderten Felder sieht, braucht diesen Hinweis nicht
    if( !empty($checkout->request['checkoutId']) && $panel->changes === null ) {
        $approvalFacts[] = cbHtml($lang['approval']['kindCheckin']);
    }

    if( !is_null($checkout->request['toStatus']) && $checkout->request['toStatus'] !== $checkout->request['fromStatus'] ) {
        $approvalFacts[] = cbHtml($lang['approval']['statusChange']) .': '. cbHtml( sprintf( $lang['workflow']['transition'], $lang['workflow'][ $checkout->request['fromStatus'] ?? 'new' ] ?? $lang['mdash'], $lang['workflow'][ $checkout->request['toStatus'] ] ?? $lang['mdash'] ) );
    }

    // Prüfer der aktuellen Stufe mit Stand (nicht, wenn man selbst als einzige Person entscheidet)
    if( !empty($checkout->approval['candidates']) )
    {
        $candidateCount = count($checkout->approval['candidates']);
        $names = [];
        foreach( $checkout->approval['candidates'] as $candidateUserId => $candidate ) {
            $names[] = cbHtml($candidate['name']) . ( isset($checkout->approval['approvals'][$candidateUserId]) ? ' ✓' : '' );
        }

        if( $candidateCount > 1 || !$checkout->approval['canDecide'] ) {
            $approvalFacts[] = cbHtml($lang['approval']['approvers']) . ( $candidateCount > 1 ? ' ('. cbHtml($lang['approval']['mode'][ $checkout->approval['step']['mode'] ] ?? '') .')' : '' ) .': '. implode(', ', $names);
        }
    }
    elseif( is_null($checkout->approval['step']) ) {
        $approvalFacts[] = cbHtml($lang['approval']['error']['noStep']);
    }

    if( !empty($approvalFacts) ) {
        echo '                    <ul class="approval-facts">'."\n                        <li>". implode("</li>\n                        <li>", $approvalFacts) ."</li>\n                    </ul>\n";
    }

    // Vor der Entscheidung zeigen, was sich geändert hat
    echo $changeSummary;

    // Prüfer der Stufe, aber eigene Anfrage: erklären, warum die Entscheidungs-Buttons fehlen
    if( $checkout->approval['selfBlocked'] ) {
        echo '                    <p>'. cbHtml($lang['approval']['selfBlocked']) ."</p>\n";
    }

    // Entscheidung
    if( $checkout->approval['canDecide'] )
    {
        $hasCheckout = !empty($checkout->request['checkoutId']);

        // Nach einem Fehler bleibt der Kommentar erhalten. Die Eingabetaste ist im Kommentarfeld gesperrt, sie würde
        // sonst den ersten Button („Zustimmen“) auslösen.
        $approvalComment = $comment ?? '';
?>
                    <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $post->id]); ?>" method="post" accept-charset="utf-8" class="approval-decide" id="formApprovalDecide">
                        <input type="hidden" name="id" value="<?php echo $post->id; ?>">
                        <input type="hidden" name="hash" value="<?php echo $csrf->token('approval', $post->id); ?>">
<?php if( !empty($panel->conflict['accept']) ) { ?>
                        <input type="hidden" name="stateAccept" value="<?php echo cbHtml($panel->conflict['state']); ?>">
<?php } ?>
                        <label for="approvalComment"><?php echo cbHtml($lang['approval']['comment']); ?></label>
                        <input class="form-input" type="text" id="approvalComment" name="approvalComment" value="<?php echo cbHtml($approvalComment); ?>" maxlength="1000" autocomplete="off" required<?php echo cbPart('noEnter'); ?>>
                        <div class="buttons">
                            <button type="submit" class="btn btn-green" name="approvalAction" value="approve" formnovalidate><?php echo cbHtml($lang['approval']['button'][ empty($panel->conflict['accept']) ? 'approve' : 'approveAnyway' ]); ?></button>
                            <button type="submit" class="btn btn-grey btn-ghost" name="approvalAction" value="return"><?php echo cbHtml($lang['approval']['button']['return']); ?></button>
                            <button type="submit" class="btn btn-red btn-ghost" name="approvalAction" value="reject"<?php echo cbPart('confirm', ['text' => $hasCheckout ? $lang['approval']['rejectConfirm'] : $lang['approval']['rejectConfirmStatus'] ]); ?>><?php echo cbHtml($lang['approval']['button']['reject']); ?></button>
<?php
        if( $withdrawButton !== '' ) {
            echo '                            '. $withdrawButton ."\n";
            $withdrawButton = '';
        }

        if( $unlockButton !== '' ) {
            echo '                            '. $unlockButton ."\n";
            $unlockButton = '';
        }
?>
                        </div>
                    </form>
<?php
    }

    // Verlauf
    if( !empty($checkout->approval['history']) )
    {
        echo '                    <p class="approval-history-title">'. cbHtml($lang['approval']['history']) ."</p>\n";
        echo '                    <ul class="approval-history">'."\n";

        foreach( $checkout->approval['history'] as $entry ) {
            echo '                        <li>'. cbHtml($approvalDate($entry['created'])) .' – '. cbHtml( $entry['name'] !== '' ? $entry['name'] : $lang['mdash'] ) .' ('. cbHtml( sprintf( $lang['approval']['stepNumber'], (int)$entry['stepNumber'] ) ) .'): '. cbHtml($lang['approval']['decision'][ $entry['decision'] ]) . ( !empty($entry['excluded']) ? ' – '. cbHtml( sprintf( $lang['approval']['excluded'], implode(', ', (array)json_decode($entry['excluded'], true)) ) ) : '' ) . ( !is_null($entry['comment']) ? ' – „'. cbHtml($entry['comment']) .'“' : '' ) ."</li>\n";
        }

        echo "                    </ul>\n";
    }
}

// Zurückziehen (ohne Entscheidungs-Buttons)
if( $withdrawButton !== '' ) {
    echo '                    <div class="buttons">'. $withdrawButton ."</div>\n";
}

// Sperre aufheben (ohne Entscheidungs-Buttons)
if( $unlockButton !== '' ) {
    echo '                    <div class="buttons">'. $unlockButton ."</div>\n";
}

?>
                </div>
