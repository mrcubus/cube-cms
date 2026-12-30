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
<?php

// Status
if( $rule->deleted ) {
    echo '                <span class="badge badge-grey">'. cbHtml($lang['deleted']) ."</span>\n";
}

// Sichtbarkeit
elseif( in_array($rule->status, ['active', 'inactive']) ) {
    echo '                <span class="badge badge-'. ( $rule->status == 'active' ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$rule->status]) ."</span>\n";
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
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $rule->id]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="id" value="<?php echo $rule->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token('recover', $rule->id); ?>">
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
                                <li><button type="button" data-area="rule" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 4] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['code'] ); ?></span></button></li>
                                <li><button type="button" data-area="rule" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['usage'] ); ?></span></button></li>
                                <li><button type="button" data-area="rule" data-tab="4"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 4 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['info'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 4] ) ) { echo ' x'; } ?>">
                                <div class="card-field">
                                    <div class="card-label"><?php echo cbHtml($lang['label']['code']); ?></div>
                                    <div class="card-content">
<?php if( $code !== null ) { ?>
                                        <div class="card-code-read"><?php echo $code; ?></div>
<?php } else { ?>
                                        <div class="card-plaintext"><p><?php echo cbHtml($lang['rule']['noCode']); ?></p></div>
<?php } ?>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
<?php

if( $containers )
{
    echo '                                <div class="card-rights">
                                    <table>
                                        <tr>
                                            <th class="first"></th>
                                            <th></th>
                                            <th class="last"><button type="button" data-rule="available">'. cbHtml($lang['label']['ruleAvailable']) .'</button></th>
                                        </tr>'."\n";

    foreach( $containers as $key => $value )
    {
        echo '                                        <tr>
                                            <td class="text';

        if( isset($value['depth']) && $value['depth'] > 0 ) {
            echo ' parent" style="padding-left: '. ( 10+$value['depth']*30 ) .'px';
        }

        echo '">';

        if( isset($value['depth']) && $value['depth'] > 0 ) {
            echo '<span class="root" style="left: '. ( ($value['depth']*30)-15 ) .'px"></span>';
        }

        echo cbHtml($value['title']) .'</td>
                                            <td><span class="badge badge-'. ( $value['type'] == 'content' ? 'blue' : 'violet' ) .'">'. cbHtml($lang['rule']['type'][$value['type']]) .'</span></td>
                                            <td class="'. ( in_array($key, $rule->available, true) ? 'true' : 'false' ) .'"><span></span></td>
                                        </tr>'."\n";
    }

    unset($key);
    unset($value);

    echo "                                    </table>
                                </div>\n";
}
else
{
    echo cbHtml($lang['rule']['noContentContainer']);
}

?>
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
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col" style="flex: 0 0 auto; width: 300px">
                    <div class="card">
                        <div class="card-body">
                            <div class="card-fieldset">
                                <div class="card-field">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['name'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($rule->name); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['function'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php  echo cbHtml($rule->function); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['status'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-badge <?php echo ( $rule->status == 'active' ) ? 'green' : 'lightgrey'; ?>"><?php echo cbHtml($lang[$rule->status]); ?></div>
                                    </div>
                                </div>
<?php if( !is_null($rule->comment) ) { ?>
                                <div class="card-field">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['comment'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbAutolink(['text' => cbHtml($rule->comment ), 'scheme' => false, 'www' => true, 'query' => true, 'fragment' => true, 'cut' => false, 'attributes' => ' target="_blank"']); ?></p>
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
    $lightboxHeadline = $lang['headline']['ruleDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['rule']['warning'];
} else {
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['ruleDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['rule']['warning2'];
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
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => $deleteAction, 'id' => $rule->id]); ?>" class="x" enctype="multipart/form-data" id="formSubmit" method="post">
            <input type="hidden" name="id" value="<?php echo $rule->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($deleteAction, $rule->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
