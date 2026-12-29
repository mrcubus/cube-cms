<?php

/* Status neben der Überschrift eines Beitrags */

// Erwartet: $post, $lang

if( $post->deleted ) {
    echo '                <span class="badge badge-grey">'. cbHtml($lang['deleted']) ."</span>\n";
    return;
}

$status = $post->status();
$statusClass = [
    'active'    => 'badge-green badge-online',
    'draft'     => 'badge-lightbrown badge-draft',
    'expired'   => 'badge-grey badge-expired',
    'inactive'  => 'badge-lightgrey badge-inactive',
    'planned'   => 'badge-azure badge-planned',
    'private'   => 'badge-black badge-private',
    'unplanned' => 'badge-fuchsia badge-offline'
];

echo '                <span class="badge '. $statusClass[$status] .'">'. cbHtml($lang['status'][$status]) ."</span>\n";

?>
