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
                </div>
<?php

if( !empty($buttons) )
{
    echo '                <div class="col">
                    <div class="buttons">'."\n";

    if( !empty($buttons) ) {
        echo cbButtons($buttons);
    }

    echo "                    </div>
                </div>\n";
}

?>
            </div>
        </div>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-table">
                            <table>
                                <tr>
                                    <th class="start main-cell"><span><?php echo cbHtml($lang['table']['label']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['type']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['fieldname']); ?></span></th>
                                    <th class="end"></th>
                                </tr>
<?php

// Zeilen der Tabelle, für Systemfelder und eigene Felder gleich
$renderRows = function(array $fields) use ($baseUrl, $lang): void
{
    foreach( $fields as $field )
    {
        $url = $baseUrl .'?'. cbBuildQuery(['id' => $field['id']]);

        echo '                                <tr>
                                    <td class="start text"><a href="'. $url .'">'. cbHtml($field['label']) .'</a></td>
                                    <td class="type"><span class="badge badge-'. cbFieldBadgeColor($field['type']) .' badge-field-'. $field['type'] .'">'. $lang['field']['type'][$field['type']] .'</span></td>
                                    <td>'. cbHtml($field['fieldname']) .'</td>
                                    <td class="end"><a href="'. $url .'" class="btn btn-white">'. cbHtml($lang['button']['open']) ."</a></td>
                                </tr>\n";
    }
};

$renderRows($systemFields);

?>
                            </table>
                        </div>
                    </div>
<?php if( $customFields ) { ?>
                    <div class="card">
                        <div class="card-subheadline">
                            <h2><?php echo cbHtml($lang['content']['fieldsCustom']); ?></h2>
                        </div>
                        <div class="card-table">
                            <table>
                                <tr>
                                    <th class="start main-cell"><span><?php echo cbHtml($lang['table']['label']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['type']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['fieldname']); ?></span></th>
                                    <th class="end"></th>
                                </tr>
<?php $renderRows($customFields); ?>
                            </table>
                        </div>
                    </div>
<?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal x" id="lightbox1">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lang['headline']['contentFieldsLightbox']); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <div class="fields">
<?php

$icons = [
    'action' => 'click',
    'checkbox' => 'checkbox',
    'coordinates' => 'world',
    'date' => 'calendar',
    'float' => 'decimal',
    'headline' => 'h-1',
    'index' => 'database',
    'integer' => 'number-123',
    'link' => 'arrow-move-right',
    'note' => 'note',
    'password' => 'lock-password',
    'relation' => 'arrows-split-2',
    'search' => 'search',
    'select' => 'list-check',
    'text' => 'align-justified',
    'thumbnail' => 'photo',
    'upload' => 'upload'
];

foreach( $fieldTypes as $type => $name ) {
    echo '                <a href="'. $baseUrl .'?'. cbBuildQuery(['action' => 'new', 'container' => $container->id, 'type' => $type]) .'" class="select">
                    '. cbRenderSvg(C_BACKEND_PATH .'img/icon/'. $icons[$type] .'.svg') .'
                    <span>'. $name .'</span>
                </a>'."\n";
}

?>
            </div>
        </div>
    </div>
    <div class="modal-blur"></div>
</div>
