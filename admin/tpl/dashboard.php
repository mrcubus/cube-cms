<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

?>
    <div class="page">
<?php

if( $lists )
{
    $date = function( ?string $value ): string {
        return $value === null ? '' : date('d.m.Y H:i', strtotime($value));
    };

    $title = function( array $row ) use ( $lang ): string {
        return '<a href="'. $row['url'] .'">'. cbHtml((string)$row['title'] !== '' ? $row['title'] : $lang['untitled']) .'</a>';
    };

    // Karte mit Tabelle ausgeben; $count: Anzahl neben der Überschrift
    $card = function( string $headline, string $hint, array $columns, array $rows, callable $cells, bool $count = true ) use ( $lang ): void {
        echo '                    <div class="card dashboard-card">
                        <div class="card-header"><h2>'. cbHtml($headline) . ( $count ? ' <span class="badge badge-grey">'. count($rows) .'</span>' : '' ) .'</h2></div>'."\n";

        if( $hint !== '' ) {
            echo '                        <p class="dashboard-hint">'. cbHtml($hint) ."</p>\n";
        }

        echo '                        <div class="card-table">
                            <table>
                                <tr>'."\n";

        foreach( $columns as $column ) {
            echo '                                    <th>'. cbHtml($column) ."</th>\n";
        }

        echo "                                </tr>\n";

        foreach( $rows as $row )
        {
            echo "                                <tr>\n";

            foreach( $cells($row) as $cell ) {
                echo '                                    <td>'. $cell ."</td>\n";
            }

            echo "                                </tr>\n";
        }

        echo '                            </table>
                        </div>
                    </div>'."\n";
    };

?>
        <div class="sticky">
            <div class="page-header">
                <div class="col">
                    <h1><?php echo cbHtml($lang['navMain']['dashboard']); ?></h1>
                </div>
            </div>
        </div>
        <div class="page-body">
            <div class="row">
                <div class="col">
<?php

    include C_BACKEND_PATH .'tpl/dashboardApproval.php';
    include C_BACKEND_PATH .'tpl/dashboardPosts.php';

?>
                </div>
            </div>
        </div>
<?php

}

// Noch nichts vorhanden oder keine Rechte (z. B. Superadmin)
else
{

?>
        <div class="page-empty">
            <div class="page-empty-img">
                <?php echo trim(cbRenderSvg(C_BACKEND_PATH .'img/empty.svg')); ?>
            </div>
            <h2><?php echo cbHtml($lang['navMain']['dashboard']); ?></h2>
            <p><?php echo cbHtml($lang['dashboard']['empty']); ?></p>
        </div>
<?php } ?>
    </div>
</div>
