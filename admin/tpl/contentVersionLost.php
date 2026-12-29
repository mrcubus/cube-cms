<?php

/* Angaben einer Version, die sich nicht wiederherstellen lassen (Versionen und Bearbeiten-Formular) */

// Erwartet: $versionLost (cbPostVersionLost, beim Wiederherstellen ergänzt um 'reason' => 'value')

foreach( ['value', 'target', 'file', 'status', 'field'] as $lostReason )
{
    $lostItems = array_filter( $versionLost, fn($item) => $item['reason'] === $lostReason );

    if( empty($lostItems) ) {
        continue;
    }

    echo '            <p><strong>'. cbHtml($lang['content']['version']['lost'][$lostReason]) ."</strong></p>\n            <ul>\n";

    foreach( $lostItems as $lostItem ) {
        echo '                <li><strong>'. cbHtml($lostItem['label']) .'</strong>'. ( $lostItem['text'] === '' ? '' : ': '. nl2br( cbHtml($lostItem['text']), false ) ) ."</li>\n";
    }

    echo "            </ul>\n";
}

?>
