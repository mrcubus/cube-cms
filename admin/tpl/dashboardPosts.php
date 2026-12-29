<?php

/* Dashboard: anstehende Termine und zuletzt bearbeitete Beiträge */

// Erwartet $lists (Dashboard\PostDates) und aus tpl/dashboard.php: $card, $title, $date

// Zuletzt bearbeitet
if( !empty($lists['recent']) )
{
    $card(
        $lang['dashboard']['recent'],
        '',
        [ $lang['table']['title'], $lang['dashboard']['container'], $lang['table']['status'], $lang['dashboard']['changedBy'], $lang['dashboard']['changed'] ],
        $lists['recent'],
        function( array $row ) use ( $title, $date, $lang ): array {
            return [
                $title($row),
                cbHtml($row['containerName']),
                cbWorkflowBadge($lang, $row['workflow']),
                cbHtml( $row['name'] !== '' ? $row['name'] : $lang['mdash'] ),
                cbHtml($date($row['date']))
            ];
        },
        false
    );
}

// Geplant und bald ablaufend
if( !empty($lists['upcoming']) )
{
    $card(
        $lang['dashboard']['upcoming'],
        $lang['dashboard']['upcomingHint'],
        [ $lang['table']['title'], $lang['dashboard']['container'], $lang['table']['status'], $lang['dashboard']['event'], $lang['dashboard']['date'] ],
        $lists['upcoming'],
        function( array $row ) use ( $title, $date, $lang ): array {
            return [
                $title($row),
                cbHtml($row['containerName']),
                cbWorkflowBadge($lang, $row['workflow']),
                cbHtml($lang['dashboard']['event_'. $row['event']]),
                cbHtml($date($row['date']))
            ];
        },
        false
    );
}

?>
