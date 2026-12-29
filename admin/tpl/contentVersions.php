<div class="body">
<?php

/* Frühere Versionen eines Beitrags */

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
                </div>
            </div>
        </div>

        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-table">
                            <table>
                                <tr>
                                    <th><span><?php echo cbHtml($lang['table']['version']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['content']['version']['date']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['changedBy']); ?></span></th>
                                    <th class="main-cell"><span><?php echo cbHtml($lang['table']['title']); ?></span></th>
                                    <th class="end"></th>
                                </tr>
<?php

        foreach( $versions as $entry )
        {
            $entryUrl = cbHtml( $baseUrl .'?'. cbBuildQuery(['action' => 'version', 'id' => $post->id, 'version' => $entry['version']]) );

            echo '                                <tr>
                                    <td><span class="secondary"># '. $entry['version'] .'</span></td>
                                    <td class="text"><a href="'. $entryUrl .'">'. cbHtml($versionDate($entry['changed'])) .'</a></td>
                                    <td>'. cbHtml( $entry['name'] !== '' ? $entry['name'] : $lang['mdash'] ) .'</td>
                                    <td>'. cbHtml( $entry['title'] ?? $lang['untitled'] ) .'</td>
                                    <td class="end"><a href="'. $entryUrl .'" class="btn btn-white">'. cbHtml($lang['button']['open']) .'</a></td>
                                </tr>'."\n";
        }

?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
