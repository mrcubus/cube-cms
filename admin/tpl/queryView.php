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
                    <span class="badge <?php echo $template->isQuery ? 'badge-pink badge-query' : 'badge-green badge-code'; ?>"><?php echo cbHtml($lang['template']['type'][$template->isQuery ? 'query' : 'code']); ?></span>
<?php

// Früherer Stand
if( $version !== null ) {
    echo '                <span class="badge badge-grey badge-version">'. cbHtml(sprintf($lang['versionX'], $version)) ."</span>\n";
}

if( $template->deleted ) {
    echo '                <span class="badge badge-grey badge-deleted">'. cbHtml($lang['deleted']) ."</span>\n";
}

?>
            </div>
<?php

if( !empty($buttons) )
{
    echo '            <div class="col">
                <div class="buttons">'."\n";

    if( !empty($buttons) )
    {
        echo cbButtons($buttons);

        if( isset($script) ) {
            echo $script;
        }
    }

    echo "                </div>
            </div>\n";
}

?>
            </div>
        </div>
<?php if( isset($errors) && !empty($errors) ) { ?>
        <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '            <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. cbHtml($error) ."</span></li>\n";
}
unset($error);

?>
        </ul>
<?php } ?>
<?php if( $canRestore ) { ?>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery($version === null ? ['id' => $template->id] : ['action' => 'version', 'id' => $template->id, 'version' => $version]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="id" value="<?php echo $template->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($version === null ? 'recover' : 'version', $template->id); ?>">
            <input type="hidden" name="recover" value="1">
            <button type="submit" name="recover" value="1"></button>
        </form>
<?php } ?>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="template" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 4] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="template" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['query']); ?></span></button></li>
                                <li><button type="button" data-area="template" data-tab="4"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 4 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['info'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 4] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['filename']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($template->filename); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['label']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($template->label); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( !is_null($template->comment) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['comment']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($template->comment); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>

                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['queryContent']); ?></span></div>
                                    <div class="card-content">
<?php

$list = array_filter($containers, fn(array $container) => $container['type'] === 'content');

if( $list )
{
    echo '                                        <div class="card-content-checkbox">'."\n";

    foreach( $list as $key => $value )
    {
        echo '                                            <span class="label">
                                                <span';

        if( $value['depth'] > 0 ) {
            echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
        }

        echo ' class="checkbox-read';

        if( in_array($key, $template->containers, true) ) {
            echo ' checked';
        }

        echo '"></span>
                                                <span class="outer"><span class="form-check-label">'. cbHtml($value['title']) .'</span></span>
                                            </span>'."\n";
    }
}
else {
    echo '                                                <div class="card-plaintext">
                                                    <p>'. cbHtml($lang['emptyContainer']) ."</p>\n";
}

?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['queryMedia']); ?></span></div>
                                    <div class="card-content">
<?php

$list = array_filter($containers, fn(array $container) => $container['type'] === 'media');

if( $list )
{
    echo '                                        <div class="card-content-checkbox">'."\n";

    foreach( $list as $key => $value )
    {
        echo '                                            <span class="label">
                                                <span';

        if( $value['depth'] > 0 ) {
            echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
        }

        echo ' class="checkbox-read';

        if( in_array($key, $template->containers, true) ) {
            echo ' checked';
        }

        echo '"></span>
                                                <span class="outer"><span class="form-check-label">'. cbHtml($value['title']) .'</span></span>
                                            </span>'."\n";
    }
}
else {
    echo '                                        <div class="card-plaintext">
                                            <p>'. cbHtml($lang['emptyContainer']) ."</p>\n";
}

?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['sortBy']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['content'][$template->sort]); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['order']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$template->order]); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-4<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 4 ) { echo ' x'; } ?>">
<?php

foreach( ['changed', 'created'] as $event )
{
    $entry = $history[$event];

    if( is_null($entry['date']) ) {
        continue;
    }

    // Wer war es? Mit Link, wenn man den Benutzer ansehen darf. Superadmins sieht nur ein Superadmin.
    $by = '';

    if( !is_null($entry['ugcId']) )
    {
        $by = cbHtml(implode($lang['nameFormat']['divider'], array_filter(array_map(fn($part) => $entry[$part] ?? null, $lang['nameFormat']['structure']), fn($part) => !is_null($part))));
        $isSuperadmin = $entry['type'] === 'superadmin';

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
<?php if( $folder->versionControl != 'disabled' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['version']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo $template->version; ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php

if( $canDelete ) {

if( $deleteAction === 'delete' ) {
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['templateDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['template']['warning'];
} else {
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['templateDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['template']['warning2'];
}

?>

<div class="modal x" id="<?php echo $lightboxId; ?>">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lightboxHeadline); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <p><?php echo cbHtml($lightboxWarning); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close" data-lightbox="<?php echo $lightboxId; ?>"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formSubmit"><?php echo cbHtml($lightboxButton); ?></button></div>
            </div>
        </div>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => $deleteAction, 'id' => $template->id]); ?>" class="x" enctype="multipart/form-data" id="formSubmit" method="post">
            <input type="hidden" name="id" value="<?php echo $template->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($deleteAction, $template->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
