<?php

/* Dashboard: Freigabe-Anfragen und Arbeitskopien */

// Erwartet $lists (Dashboard\ApprovalInbox) und aus tpl/dashboard.php: $card, $title, $date

// Art der Änderung: Inhalt (Arbeitskopie) und/oder Statuswechsel
$change = function( array $row ) use ( $lang ): string {
    $parts = [];

    if( !empty($row['checkoutId']) ) {
        $parts[] = $lang['approval']['inbox']['kindContent'];
    }

    if( !is_null($row['toStatus']) && $row['toStatus'] !== $row['fromStatus'] ) {
        $parts[] = sprintf( $lang['workflow']['transition'], $lang['workflow'][ $row['fromStatus'] ?? 'new' ] ?? $lang['mdash'], $lang['workflow'][ $row['toStatus'] ] ?? $lang['mdash'] );
    }

    return empty($parts) ? $lang['mdash'] : implode(' + ', $parts);
};

$step = function( array $row ) use ( $lang ): string {
    return sprintf( $lang['approval']['stepOf'], (int)$row['stepNumber'], (int)( $row['stepCount'] ?? 0 ) ) . ( !empty($row['stepName']) ? ' – '. $row['stepName'] : '' );
};

// Zur Freigabe bei mir
if( !empty($lists['decide']) )
{
    $card(
        $lang['approval']['inbox']['decide'],
        $lang['approval']['inbox']['decideHint'],
        [ $lang['approval']['inbox']['post'], $lang['approval']['inbox']['container'], $lang['approval']['inbox']['change'], $lang['approval']['inbox']['step'], $lang['approval']['inbox']['requestedBy'], $lang['approval']['inbox']['requested'] ],
        $lists['decide'],
        function( array $row ) use ( $title, $change, $step, $date, $lang ): array {
            return [
                $title($row),
                cbHtml($row['containerName']),
                cbHtml($change($row)),
                cbHtml($step($row)),
                cbHtml( $row['requestedByName'] !== '' ? $row['requestedByName'] : $lang['mdash'] ),
                cbHtml($date($row['requested']))
            ];
        }
    );
}

// Meine Arbeitskopien
if( !empty($lists['checkouts']) )
{
    $card(
        $lang['approval']['inbox']['checkouts'],
        '',
        [ $lang['approval']['inbox']['post'], $lang['approval']['inbox']['container'], $lang['approval']['inbox']['checkedOut'], $lang['approval']['inbox']['state'] ],
        $lists['checkouts'],
        function( array $row ) use ( $title, $date, $lang ): array {
            if( $row['returned'] ) {
                $state = '<span class="badge badge-fuchsia">'. cbHtml($lang['approval']['inbox']['stateReturned']) .'</span>';
            } elseif( $row['hasChanges'] ) {
                $state = cbHtml( sprintf( $lang['checkout']['lastSaved'], $date($row['changed'] ?? $row['checkedOut']) ) );
            } else {
                $state = cbHtml($lang['checkout']['noChanges']);
            }

            return [
                $title($row),
                cbHtml($row['containerName']),
                cbHtml($date($row['checkedOut'])),
                $state
            ];
        }
    );
}

// Meine offenen Anfragen
if( !empty($lists['mine']) )
{
    $card(
        $lang['approval']['inbox']['mine'],
        '',
        [ $lang['approval']['inbox']['post'], $lang['approval']['inbox']['container'], $lang['approval']['inbox']['change'], $lang['approval']['inbox']['step'], $lang['approval']['inbox']['requested'] ],
        $lists['mine'],
        function( array $row ) use ( $title, $change, $step, $date ): array {
            return [
                $title($row),
                cbHtml($row['containerName']),
                cbHtml($change($row)),
                cbHtml($step($row)),
                cbHtml($date($row['requested']))
            ];
        }
    );
}

// Kürzlich entschieden (eigene Anfragen, letzte 14 Tage)
if( !empty($lists['decided']) )
{
    $card(
        $lang['approval']['inbox']['recent'],
        $lang['approval']['inbox']['recentHint'],
        [ $lang['approval']['inbox']['post'], $lang['approval']['inbox']['change'], $lang['approval']['inbox']['result'], $lang['approval']['inbox']['decidedBy'], $lang['approval']['inbox']['finished'] ],
        $lists['decided'],
        function( array $row ) use ( $title, $change, $date, $lang ): array {
            $color = [ 'approved' => 'green', 'rejected' => 'red', 'returned' => 'fuchsia' ][ $row['status'] ] ?? 'grey';

            return [
                $title($row),
                cbHtml($change($row)),
                '<span class="badge badge-'. $color .'">'. cbHtml( $lang['approval']['inbox']['result_'. $row['status']] ?? $row['status'] ) .'</span>'. ( !empty($row['excluded']) ? '<br><span class="dashboard-comment">'. cbHtml( sprintf( $lang['approval']['excluded'], implode(', ', $row['excluded']) ) ) .'</span>' : '' ),
                cbHtml( $row['decidedBy'] !== '' ? $row['decidedBy'] : $lang['mdash'] ) . ( $row['comment'] !== '' ? '<br><span class="dashboard-comment">„'. cbHtml($row['comment']) .'“</span>' : '' ),
                cbHtml($date($row['finished']))
            ];
        }
    );
}

?>
