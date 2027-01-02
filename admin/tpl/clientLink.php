<?php

/* Der geöffnete Link gehört zu einem anderen Mandanten (siehe Client\ClientLink) */

// Erwartet: $names (Platzhalter => Name des Mandanten), $url (wechseln und den Eintrag öffnen)

// Ohne cbHtml(): cbButtons() maskiert die Namen der Knöpfe selbst
$text = fn(string $key) => strtr($lang['clientSwitch'][$key], $names);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, null);

?>
    <div class="page">
        <div class="row">
            <div class="col">
                <div class="page-empty">
                    <h2><?php echo cbHtml($text('headline')); ?></h2>
                    <p><?php echo cbHtml($text('text')); ?></p>
                    <div class="buttons">
<?php

cbButtons([
    ['color' => 'white', 'ghost' => true, 'name' => $text('stay'), 'url' => C_BACKEND_URL .'dashboard/'],
    ['color' => 'blue', 'name' => $text('switch'), 'url' => cbHtml($url)]
]);

?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
