<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub('settings', $navSub['headline'], $navSub['items'], null, null);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php

// Status
if( $folder->deleted ) {
    echo '                <span class="badge badge-grey badge-deleted">'. cbHtml($lang['deleted']) ."</span>\n";
}

// Sichtbarkeit
elseif( $folder->visibility == 'hidden' ) {
    echo '                <span class="badge badge-lightgrey badge-invisible">'. cbHtml($lang['hidden']) ."</span>\n";
} elseif( $folder->visibility == 'visible' ) {
    echo '                <span class="badge badge-green badge-visible">'. cbHtml($lang['visible']) ."</span>\n";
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
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $folder->id]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="id" value="<?php echo $folder->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $folder->id); ?>">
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
                                <li><button type="button" data-area="settingsTemplate" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 5, 6] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsTemplate" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                                <li><button type="button" data-area="settingsTemplate" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['versionControl'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsTemplate" data-tab="4"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 4 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['caching'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsTemplate" data-tab="5"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 5 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['trash'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsTemplate" data-tab="6"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 6 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['info'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 5, 6] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['name']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($folder->name); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['comment']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($folder->comment); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['templatesPerPage']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($folder->itemsPerPage); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['sortBy']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['sortBy'][$folder->sort ?? ''] ?? $lang['mdash']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['order']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$folder->order] ); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['visibility']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-badge <?php echo ( $folder->visibility == 'visible' ) ? 'green' : 'lightgrey'; ?>"><?php echo cbHtml($lang[$folder->visibility]); ?></div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['parent']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
<?php if( $parent ) { ?>
                                            <p><a href="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $parent->id]); ?>"><?php echo cbHtml($parent->name); ?></a></p>
<?php } else { ?>
                                            <p><?php echo cbHtml($lang['mdash']); ?></p>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['versionControl']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$folder->versionControl]); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( $folder->versionControl == 'optional' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['versionControlDefault']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['templateContainer']['versionControl'][$folder->versionControlDefault]); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( $folder->versionControl != 'disabled' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['maxVersions']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($folder->maxVersions); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-4<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 4 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['caching']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$folder->caching]); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( $folder->caching == 'enabled' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['cachetime']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php

if( $folder->cachetime )
{
    $parts = Cube\View\Duration::parts($folder->cachetime, $lang);
    echo cbHtml(Cube\View\Duration::minutes($folder->cachetime, $lang)) . ( $parts === null ? '' : '<br>= '. cbHtml($parts) );
}

?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['cacheChange']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <div class="label">
                                                <span class="toggle-read<?php echo ( $folder->cacheChange ? ' checked' : ''); ?>"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['cachedrop']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['templateContainer']['cachedrop'][$folder->cachedrop] ); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( $folder->cachedrop == 'optional' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['cachedropDefault']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['templateContainer']['cachedrop'][$folder->cachedropDefault]); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-5<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 5 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['trash']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$folder->trash] ); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( $folder->trash != 'disabled' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['recoverable']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['trash']['days'][$folder->recoverable ?? ''] ?? $lang['mdash']); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                            <div class="card-fieldset _tab-6<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 6 ) { echo ' x'; } ?>">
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
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['version']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($folder->version); ?></p>
                                        </div>
                                    </div>
                                </div>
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

// Mit $obstacle erklärt das Fenster nur, warum der Ordner gerade nicht gelöscht werden kann
if( !$folder->deleted ) {
    $lightboxAction   = 'delete';
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['templateContainerDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['templateContainer']['warning'];
} else {
    $lightboxAction   = 'deleteFinal';
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['templateContainerDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['templateContainer']['warning2'];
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
            <p><?php echo cbHtml($obstacle ?? $lightboxWarning); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close" data-lightbox="<?php echo $lightboxId; ?>"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
<?php if( $obstacle === null ) { ?>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formSubmit"><?php echo cbHtml($lightboxButton); ?></button></div>
<?php } ?>
            </div>
        </div>
<?php if( $obstacle === null ) { ?>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => $lightboxAction]); ?>" class="x" enctype="multipart/form-data" id="formSubmit" method="post">
            <input type="hidden" name="id" value="<?php echo $folder->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($lightboxAction, $folder->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
<?php } ?>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
