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
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php include C_BACKEND_PATH .'tpl/contentStatus.php'; ?>
            </div>
        </div>
        </div>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-body">
                            <div class="card-fieldset">
<?php

foreach( $relations as $fieldId => $field )
{
    echo '                                    <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label">'. cbHtml($field['label']) .'</span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <ul class="system-list">'."\n";

    foreach( $field['items'] as $relationId => $relation )
    {
        echo '                                                <li>';

        // Link nur, wenn der Benutzer den Ziel-Container sehen darf (Zone des Ziel-Containers)
        if( $relation['visibility'] != 'hidden' && $access->container($relation['zone'], 'view', $relation['containerId']) ) {
            echo '<a href="'. C_BACKEND_URL . $relation['zone'] .'/?'. cbBuildQuery(['id' => $relationId]) .'">'. cbHtml( $relation['title'] ? $relation['title'] : $lang['untitled'] ) .'</a>';
        } else {
            echo cbHtml( $relation['title'] ? $relation['title'] : $lang['untitled'] );
        }

        echo ( $relation['title'] ? '' : ' #'. $relationId);

        echo "</li>\n";
    }

    echo "                                            </ul>
                                        </div>
                                    </div>
                                </div>\n";
}

?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
