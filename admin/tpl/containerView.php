<?php

/* Beitragsart oder Medien-Ordner: lesen */

// Feld im Lesen-Modus ausgeben (Inhalt muss bereits HTML-sicher sein)
$renderField = function( string $label, string $html ): void
{
    echo '                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label">'. cbHtml($label) .'</span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p>'. $html .'</p>
                                        </div>
                                    </div>
                                </div>'."\n";
};

// Aktiver Tab
$activeTab = ( isset($_SESSION[$zone]['tab']) && in_array( (int)$_SESSION[$zone]['tab'], [2, 3, 4, 5], true ) ) ? (int)$_SESSION[$zone]['tab'] : 1;

?>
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
if( $container->deleted ) {
    echo '                    <span class="badge badge-grey">'. cbHtml($lang['deleted']) ."</span>\n";
}

// Sichtbarkeit
elseif( $container->visibility == 'hidden' ) {
    echo '                    <span class="badge badge-lightgrey badge-invisible">'. cbHtml($lang['hidden']) ."</span>\n";
} elseif( $container->visibility == 'visible' ) {
    echo '                    <span class="badge badge-green badge-visible">'. cbHtml($lang['visible']) ."</span>\n";
}

?>
                </div>
<?php if( !empty($buttons) ) { ?>
                <div class="col">
                    <div class="buttons">
<?php

echo cbButtons($buttons);

if( isset($script) ) {
    echo $script;
}

?>
                    </div>
                </div>
<?php } ?>
            </div>
        </div>
<?php if( !empty($errors) ) { ?>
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
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $container->id]); ?>" class="x" enctype="multipart/form-data" id="formRecover" method="post">
            <input type="hidden" name="id" value="<?php echo $container->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $container->id); ?>">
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
<?php

foreach( [1 => 'general', 2 => 'settings', 3 => 'versionControl', 4 => 'trash', 5 => 'info'] as $tabNo => $tabKey ) {
    echo '                                <li><button type="button" data-area="'. cbHtml($zone) .'" data-tab="'. $tabNo .'"'. ( $activeTab === $tabNo ? ' class="a"' : '' ) .'><span>'. cbHtml($lang['tab'][$tabKey]) ."</span></button></li>\n";
}

unset($tabNo, $tabKey);

?>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( $activeTab !== 1 ) { echo ' x'; } ?>">
<?php

// Name
$renderField($lang['label']['name'], cbHtml($container->name));

// Kommentar
$renderField($lang['label']['comment'], cbHtml($container->comment));

?>
                            </div>
                            <div class="card-fieldset _tab-2<?php if( $activeTab !== 2 ) { echo ' x'; } ?>">
<?php

// Einträge pro Seite
$renderField($lang['label']['itemsPerPage'], cbHtml($container->itemsPerPage));

// Sortieren nach
$renderField($lang['label']['sortBy'], cbHtml($lang['sortBy'][$container->sort ?? ''] ?? $container->sort));

// Reihenfolge
$renderField($lang['label']['order'], cbHtml($lang[$container->order] ?? $container->order));

// Sichtbarkeit
$renderField(
    $lang['label']['visibility'],
    '<span class="badge badge-'. ( $container->visibility == 'visible' ? 'green badge-visible' : 'lightgrey badge-invisible' ) .'">'. cbHtml($lang[$container->visibility] ?? $container->visibility) .'</span>'
);

// Eltern-Element
$renderField(
    $lang['label']['parent'],
    $parent
        ? '<a href="'. $baseUrl .'?'. cbBuildQuery(['id' => $parent->id]) .'">'. cbHtml($parent->name) .'</a>'
        : cbHtml($lang['mdash'])
);

// Standard-Workflow
if( $workflow !== null )
{
    $html = cbHtml($workflow);

    if( $access->admin('workflow', 'view') ) {
        $html = '<a href="'. C_BACKEND_URL .'workflow/?'. cbBuildQuery(['id' => $container->defaultWorkflow]) .'">'. $html .'</a>';
    }
} else {
    $html = '<span class="highlight pink">'. cbHtml($lang['content']['noDefaultWorkflow']) .'</span>';
}

$renderField($lang['label']['defaultWorkflow'], $html);

// Auschecken erforderlich (nur Beitragsarten)
if( $type === Cube\Container\ContainerType::Content ) {
    $renderField($lang['label']['checkout'], cbHtml( $container->checkout ? $lang['container']['checkout']['required'] : $lang['container']['checkout']['direct'] ));
}

// Cache leeren
$renderField(
    $lang['label']['cachedrop'],
    cbHtml($lang['content']['cachedrop'][$container->cachedrop ?? 'never'])
);

// Icon (nur, wenn Datei und Übersetzung existieren)
$iconOk = !empty($container->icon) && !empty($lang['container']['icon'][$container->icon]) && is_file(C_BACKEND_PATH .'img/icon/'. basename($container->icon));

// Icon wie in der Auswahl beim Bearbeiten: Grafik und Name
$renderField(
    $lang['label']['icon'],
    $iconOk
        ? '<span class="icon-view">'. cbRenderSvg(C_BACKEND_PATH .'img/icon/'. basename($container->icon)) .'<span>'. cbHtml($lang['container']['icon'][$container->icon]) .'</span></span>'
        : cbHtml($lang['mdash'])
);

// Standard-Template
if( $template !== null )
{
    $html = cbHtml($template);

    if( $access->admin('template', 'view') ) {
        $html = '<a href="'. C_BACKEND_URL .'template/?'. cbBuildQuery(['id' => $container->defaultTemplate]) .'">'. $html .'</a>';
    }
} else {
    $html = cbHtml($lang['content']['noDefaultTemplate']);
}

$renderField($lang['label']['defaultTemplate'], $html);

// Export (erlaubte Formate)
include_once C_BACKEND_PATH .'function/function.cbExportFormats.php';
$exportNames = array_intersect_key( cbExportFormats(), array_flip($container->export) );

$renderField($lang['label']['export'], cbHtml( empty($exportNames) ? $lang['content']['exportNone'] : implode(', ', $exportNames) ));

?>
                            </div>
                            <div class="card-fieldset _tab-3<?php if( $activeTab !== 3 ) { echo ' x'; } ?>">
<?php

// Versionierung
$renderField($lang['label']['versionControl'], cbHtml($lang[$container->versionControl] ?? $container->versionControl));

// Standard bei optionaler Versionierung
if( $container->versionControl == 'optional' ) {
    $renderField($lang['label']['versionControlDefault'], cbHtml($text['versionControl'][$container->versionControlDefault] ?? $container->versionControlDefault));
}

// Max. Anzahl Versionen
if( $container->versionControl != 'disabled' ) {
    $renderField($lang['label']['maxVersions'], cbHtml($container->maxVersions));
}

?>
                            </div>
                            <div class="card-fieldset _tab-4<?php if( $activeTab !== 4 ) { echo ' x'; } ?>">
<?php

// Papierkorb
$renderField($lang['label']['trash'], cbHtml($lang[$container->trash] ?? $container->trash));

// Wiederherstellbar
if( $container->trash != 'disabled' ) {
    $renderField($lang['label']['recoverable'], cbHtml($lang['trash']['days'][$container->recoverable ?? ''] ?? $lang['mdash']));
}

?>
                            </div>
                            <div class="card-fieldset _tab-5<?php if( $activeTab !== 5 ) { echo ' x'; } ?>">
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

    $renderField($lang['label'][$event], date($_SESSION['dateFormat'] .', '. $timeFormat, strtotime($entry['date'])) . $by);
}

// Version
$renderField($lang['label']['version'], cbHtml($container->version));

?>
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

// Mit $obstacle erklärt das Fenster nur, warum der Container gerade nicht gelöscht werden kann
if( !$container->deleted ) {
    $lightboxAction   = 'delete';
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline'][$type->key() .'Delete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $text['warning'];
} else {
    $lightboxAction   = 'deleteFinal';
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline'][$type->key() .'DeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $text['warning2'];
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
            <input type="hidden" name="id" value="<?php echo $container->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($lightboxAction, $container->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
<?php } ?>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
