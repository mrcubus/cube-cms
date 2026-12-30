<?php

use Cube\User\User;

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
if( $api->deleted ) {
    echo '                <span class="badge badge-black badge-deleted">'. cbHtml($lang['deleted']) ."</span>\n";
} else {
    echo '                <span class="badge badge-'. ( $api->isActive() ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$api->isActive() ? 'active' : 'inactive']) ."</span>\n";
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
<?php if( $api->deleted ) { ?>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $api->id]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $api->id); ?>">
            <input type="hidden" name="id" value="<?php echo $api->id; ?>">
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
                                <li><button type="button" data-area="settingsApi" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 5] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['settings'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="5"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 5 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['rightsApi'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['status'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="4"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 4 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['info'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">

                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3, 4, 5] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['name']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($api->name); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( !is_null($api->comment) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['comment']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($api->comment); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>

                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['apiIssuer']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <pre><?php echo cbHtml($api->issuer); ?></pre>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['apiKid']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <pre><?php echo cbHtml($api->kid); ?></pre>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['apiPublicKey']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <pre><?php echo cbHtml($api->publicKey); ?></pre>
                                        </div>
                                    </div>
                                </div>
<?php if( $privateKey !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label">
                                        <span class="label"><?php echo cbHtml($lang['label']['apiPrivateKey']); ?></span>
                                    </div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <pre><?php echo cbHtml($privateKey); ?></pre>
                                            <div class="dl-link">
                                                <?php echo cbHtml($lang['label']['apiPrivateKeyNote']); ?><br>
                                                ↪ <button type="button" id="cbDownloadPrivateKey"<?php echo cbPart('downloadOnce', ['url' => C_BACKEND_URL .'downloadPrivateKey/', 'text' => $lang['label']['apiPrivateKeyDownloading']]); ?>><?php echo cbHtml($lang['label']['apiPrivateKeyDownload']); ?></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>

                            <div class="card-fieldset _tab-5<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 5 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['groups']); ?></span></div>
                                    <div class="card-content">
<?php

if( $groups )
{
    echo '                                        <div class="card-content-checkbox">'."\n";

    foreach( $groups as $key => $value )
    {
        echo '                                            <span class="label">
                                                <span';

        if( $value['depth'] > 0 ) {
            echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
        }

        echo ' class="checkbox-read';

        if( in_array($key, $groupIds, true) ) {
            echo ' checked';
        }

        echo '"></span>
                                                <span class="outer"><span class="form-check-label">'. cbHtml($value['name']) .'</span></span>
                                            </span>'."\n";
    }
}
else
{
    echo '                                                <div class="card-plaintext">
                                                    <p>'. cbHtml($lang['apiNoGroups']) ."</p>\n";
}


?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['status']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-badge <?php echo ( $api->status === 'active' ) ? 'green' : 'lightgrey'; ?>"><?php echo cbHtml($lang['status'][$api->status]); ?></div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['valid']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang[$api->limited ? 'limited' : 'permanent']); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( $api->limited ) { ?>
<?php if( $api->validFrom !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['validFrom']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($api->validFrom)); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( $api->validTill !== null ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['validTill']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo date( $_SESSION['dateFormat'] .', '. $timeFormat, strtotime($api->validTill)); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php } ?>
                            </div>

                            <div class="card-fieldset _tab-4<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 4 ) { echo ' x'; } ?>">
<?php

foreach( ['changed', 'created'] as $event )
{
    $entry = $history[$event];

    if( $entry['date'] === null ) {
        continue;
    }

    // Wer war es? Mit Link, wenn der Benutzer dessen Gruppe sehen darf
    $by = '';

    if( $entry['ugcId'] !== null )
    {
        $by = cbHtml(User::nameOf($entry, $lang));

        if( $entry['deleted'] == 1 ) {
            $by = '<strike>'. $by .'</strike>';
        } elseif( $access->container('group', 'view', (string)$entry['groupId']) ) {
            $by = '<a href="'. C_BACKEND_URL .'user/?'. cbBuildQuery(['id' => $entry['ugcId']]) .'">'. $by .'</a>';
        }

        $by = ' '. $lang['by'] .' '. $by;
    }

?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label'][$event]); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext"><p><?php echo date($_SESSION['dateFormat'] .', '. $timeFormat, strtotime($entry['date'])) . $by; ?></p></div>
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

if( !$api->deleted ) {
    $lightboxAction   = 'delete';
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['apiDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['api']['warning'];
} else {
    $lightboxAction   = 'deleteFinal';
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['apiDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['api']['warning2'];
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
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => $lightboxAction]); ?>" class="x" enctype="multipart/form-data" id="formSubmit" method="post">
            <input type="hidden" name="id" value="<?php echo $api->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($lightboxAction, $api->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
