<div class="body">
<?php

/* Eine frühere Version: aktueller Beitrag mit den Unterschieden */

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub( $zone, $navSub['headline'], $navSub['items'], null, null);

$versionDate = fn( ?string $value ): string => is_null($value) ? $lang['mdash'] : date( 'd.m.Y, '. $timeFormat, strtotime($value) );

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col flex-row">
                    <h1><?php echo cbHtml($h1); ?></h1>
                    <span class="badge badge-grey badge-version"><?php echo cbHtml( sprintf($lang['versionX'], $version['version']) ); ?></span>
                </div>
<?php if( !empty($buttons) ) { ?>
                <div class="col">
                    <div class="buttons">
<?php echo cbButtons($buttons); ?>
                    </div>
                </div>
<?php } ?>
            </div>
        </div>

        <div class="approval-box" id="version">
            <p><strong><?php echo cbHtml( sprintf( $lang['content']['version']['stand'], $versionDate($version['changed']), $version['name'] !== '' ? $version['name'] : $lang['mdash'] ) ); ?></strong> <?php echo cbHtml( $lang['content']['version'][ !$changes ? 'same' : 'hint' ] ); ?></p>
<?php

    if( $changes )
    {
        $changeLinks = [];
        foreach( array_keys($changes) as $changeFieldId ) {
            $changeLinks[] = '<a href="#change-'. (int)$changeFieldId .'" data-change-link>'. cbHtml($area->fields['view'][$changeFieldId]['label']) .'</a>';
        }
        echo '            <p class="approval-changes"><strong>'. cbHtml($lang['content']['version']['different']) .'</strong> '. implode(' · ', $changeLinks) ."</p>\n";
    }

    include C_BACKEND_PATH .'tpl/contentVersionLost.php';

    if( !empty($notice) ) {
        echo '            <p>'. cbHtml($notice) ."</p>\n";
    }

?>
        </div>
<?php if( !is_null($area->structure['view']) ) { ?>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
<?php

        echo cbContentView(
            $versionLang,            # Sprachdatei
            $pdo,                    # DB-Verbindung
            $permission,             # Zugriffsrechte
            $timeFormat,
            $post->id,               # Post-ID
            $zone,                   # Zone
            $container,              # Container-Daten (Array)
            $area->structure['view'], # Struktur-Array
            $area->fields['view'],   # Array aller Felder
            [$post->id => $content], # Inhalte (Array)
            (string)$post->id,       # Pfad (für Formular-Felder)
            $param,                  # URL-Parameter
            $changes                 # Unterschiede
        );

?>
                    </div>
                </div>
            </div>
        </div>
<?php } ?>
    </div>
</div>
