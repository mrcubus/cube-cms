<?php

/* Globale Suche: Treffertabelle eines Bereichs ($section, $items) */

[$nameHeading, $containerHeading, $statusHeading] = $section['headings'];

?>
                        <div class="card-table">
                            <table>
                                <tr>
                                    <th><span><?php echo cbHtml($lang['table']['id']); ?></span></th>
                                    <th class="main-cell"><span><?php echo cbHtml($nameHeading); ?></span></th>
                                    <th><span><?php echo cbHtml($containerHeading); ?></span></th>
                                    <th><span><?php echo cbHtml($statusHeading); ?></span></th>
                                    <th class="end"></th>
                                </tr>
<?php

foreach( $items as $item )
{
    [$statusType, $status] = $item['status'];

    // Farbe und Text wie in den Übersichten
    $badge = match( $statusType ) {
        'workflow'     => $status === null ? '' : cbWorkflowBadge($lang, $status),
        'templateType' => '<span class="badge badge-'. ( $status === 'code' ? 'green badge-code' : 'pink badge-query' ) .'">'. cbHtml($lang['template']['type'][$status]) .'</span>',
        'status'       => '<span class="badge badge-'. match( $status ) {
            'active'      => 'green badge-active',
            'unconfirmed' => 'grey badge-pending',
            default       => 'lightgrey badge-inactive'
        } .'">'. cbHtml($lang['status'][$status]) .'</span>'
    };

    $link = '<a href="'. cbHtml($item['url']) .'">'. cbHtml($item['title'] !== '' ? $item['title'] : $lang['untitled']) .'</a>';

    // Unter dem Namen: Eltern-Beiträge, Dateiname oder E-Mail-Adresse
    $name = $item['path'] === '' ? '<div class="flexbox">'. $link .'</div>' : $link .'<b class="path">'. cbHtml($item['path']) .'</b>';

?>
                                <tr>
                                    <td><span class="secondary"><?php echo $item['id']; ?></span></td>
                                    <td class="text"><?php echo $name; ?></td>
                                    <td><?php echo cbHtml($item['container']); ?></td>
                                    <td<?php if( $badge !== '' ) { echo ' class="type"'; } ?>><?php echo $badge; ?></td>
                                    <td class="end"><a href="<?php echo cbHtml($item['url']); ?>" class="btn btn-white"><?php echo cbHtml($lang['button']['open']); ?></a></td>
                                </tr>
<?php } ?>
                            </table>
                        </div>
