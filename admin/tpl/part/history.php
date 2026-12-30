<?php

/* Wann und von wem wurde der Eintrag geändert und erstellt? */

// Erwartet: $history (siehe historyOf() in Database\Repository), $access, $lang, $timeFormat

foreach( ['changed', 'created'] as $event )
{
    $entry = $history[$event];

    if( $entry['date'] === null ) {
        continue;
    }

    // Mit Link, wenn man den Benutzer ansehen darf. Superadmins sieht nur ein Superadmin.
    $by = '';

    if( $entry['ugcId'] !== null )
    {
        $by = cbHtml(Cube\User\User::nameOf($entry, $lang));
        $isSuperadmin = ( $entry['type'] ?? null ) === 'superadmin';

        if( $entry['deleted'] == 1 ) {
            $by = '<strike>'. $by .'</strike>';
        } elseif( $isSuperadmin ? $access->isSuperadmin() : $access->container('group', 'view', (string)$entry['groupId']) ) {
            $by = '<a href="'. C_BACKEND_URL . ( $isSuperadmin ? 'superadmin' : 'user' ) .'/?'. cbBuildQuery(['id' => $entry['ugcId']]) .'">'. $by .'</a>';
        }

        $by = ' '. $lang['by'] .' '. $by;
    }

?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label'][$event]); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo date($_SESSION['dateFormat'] .', '. $timeFormat, strtotime($entry['date'])) . $by; ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
