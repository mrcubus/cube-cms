<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub( $zone, $navSub['headline'], $navSub['items'], null, null);

?>
    <div class="page">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
            </div>
<?php

if( !empty($buttons) )
{
    echo '            <div class="col">
                <div class="buttons">'."\n";

    echo cbButtons($buttons);

    echo "                </div>
            </div>\n";
}

?>
        </div>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-table">
                            <table>
                                <tr>
                                    <th><span><?php echo cbHtml($lang['table']['version']); ?></span></th>
                                    <th class="main-cell"><span><?php echo cbHtml($lang['table']['lastChange']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['createdBy']); ?></span></th>
                                    <th class="end"></th>
                                </tr>
<?php

foreach( $versions as $entry )
{
    $url = $baseUrl .'?'. cbBuildQuery(['action' => 'version', 'id' => $template->id, 'version' => $entry['version']]);
    $by = cbHtml(implode($lang['nameFormat']['divider'], array_filter(array_map(fn($part) => $entry[$part] ?? null, $lang['nameFormat']['structure']), fn($part) => !is_null($part))));

    echo '                                <tr>
                                    <td><span class="secondary"># '. (int)$entry['version'] .'</span></td>
                                    <td class="text"><a href="'. $url .'">'. ( is_null($entry['date']) ? cbHtml($lang['mdash']) : date($_SESSION['dateFormat'] .', '. $timeFormat, strtotime($entry['date'])) ) .'</a></td>
                                    <td>'. ( $entry['deleted'] == 1 ? '<strike>'. $by .'</strike>' : $by ) .'</td>
                                    <td class="end"><a href="'. $url .'" class="btn btn-white">'. cbHtml($lang['button']['open']) .'</a></td>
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