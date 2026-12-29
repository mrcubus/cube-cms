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
        <div class="page-header">
            <div class="col">
                <h1><?php echo cbHtml($h1); ?></h1>
            </div>
<?php if( !empty($buttons) ) { ?>
            <div class="col">
                <div class="buttons">
<?php

cbButtons($buttons);
echo $script ?? '';

?>
                </div>
            </div>
<?php } ?>
        </div>
<?php

// Fehler und Hinweise aus der letzten Aktion
foreach( $notices as $notice )
{
    $success = ( $notice['type'] == 'success' );

    echo '        <ul class="page-error'. ( $success ? ' page-success' : '' ) .'">
            <li>'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/'. ( $success ? 'check.svg' : 'alert-triangle.svg' )) .'<span>'. cbHtml($notice['text']) ."</span></li>
        </ul>\n";
}
unset($notice);

?>
        <div class="page-body">
            <div class="row">
                <div class="col">
<?php if( !is_null($policy) ) { ?>
                    <form accept-charset="utf-8" action="<?php echo $baseUrl; ?>" class="card" id="formSubmit" method="post">
                        <input type="hidden" name="hash" value="<?php echo $csrf->token('save'); ?>">
                        <input type="hidden" name="submitForm" value="1">
                        <div class="card-body">
                            <div class="card-fieldset">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label" id="policyLabel"><?php echo cbHtml($lang['twoFactor']['title']); ?></span></div>
                                    <div class="card-content" role="radiogroup" aria-labelledby="policyLabel">
<?php

foreach( Cube\Security\SecurityRepository::POLICIES as $value )
{
    // Ohne eigene Zwei-Faktor-Anmeldung ist nur "Freiwillig" wählbar
    $disabled = ( !$protected && $value !== 'none' && $policy !== $value );

    echo '                                        <label style="align-items: center; display: flex; gap: 10px; margin: 8px 0'. ( $disabled ? '; opacity: 0.5' : '' ) .'"><input class="form-checkbox" type="radio" name="policy" value="'. $value .'"'. ( $policy === $value ? ' checked' : '' ) . ( $disabled ? ' disabled' : '' ) .'> <span>'. cbHtml($lang['twoFactor']['policy'][$value]) ."</span></label>\n";
}
unset($value, $disabled);

?>
                                        <small class="form-hint"><?php echo cbHtml($lang['twoFactor']['policy']['hint']); ?></small>
<?php if( !$protected ) { ?>
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['twoFactor']['policy']['own']); ?> <a href="<?php echo C_BACKEND_URL .'profile/?'. cbBuildQuery(['action' => 'twoFactor']); ?>"><?php echo cbHtml($lang['twoFactor']['button']['setup']); ?></a></p>
                                        </div>
<?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
<?php } ?>
                    <div class="card dashboard-card">
                        <div class="card-header"><h2><?php echo cbHtml($lang['twoFactor']['missing']['headline']); ?><?php if( !is_null($accounts) ) { ?> <span class="badge badge-grey"><?php echo $accounts['missing']; ?></span><?php } ?></h2></div>
                        <p class="dashboard-hint"><?php

if( is_null($accounts) ) {
    echo cbHtml($lang['user']['error'][25]);
} elseif( $accounts['missing'] === 0 ) {
    echo cbHtml($lang['twoFactor']['missing']['empty']);
} else {
    echo cbHtml(sprintf($lang['twoFactor']['missing']['count'], $accounts['missing'], $accounts['total']));
}

?></p>
<?php if( !empty($accounts['items']) ) { ?>
                        <div class="card-table">
                            <table>
                                <tr>
                                    <th><?php echo cbHtml($lang['table']['name']); ?></th>
                                    <th><?php echo cbHtml($lang['table']['email']); ?></th>
                                    <th><?php echo cbHtml($lang['twoFactor']['missing']['type']); ?></th>
                                    <th><?php echo cbHtml($lang['twoFactor']['title']); ?></th>
                                    <th><?php echo cbHtml($lang['navSub']['clients']); ?></th>
                                    <th><?php echo cbHtml($lang['label']['lastLogin']); ?></th>
                                </tr>
<?php

foreach( $accounts['items'] as $account )
{
    $name = Cube\User\User::nameOf($account, $lang);
    $type = $account['type'];
    $required = ( $policy === 'all' || ( $policy === 'admin' && $type !== 'user' ) );

    echo '                                <tr>
                                    <td>'. cbHtml( $name !== '' ? $name : $lang['mdash'] ) .'</td>
                                    <td>'. cbHtml($account['email']) .'</td>
                                    <td class="type"><span class="badge badge-'. ['superadmin' => 'violet', 'admin' => 'red', 'user' => 'blue'][$type] .' badge-'. $type .'">'. cbHtml($lang['user']['type'][$type]) .'</span></td>
                                    <td class="type"><span class="badge badge-'. ( $required ? 'orange' : 'lightgrey' ) .'">'. cbHtml($lang['twoFactor']['missing'][ $required ? 'required' : 'voluntary' ]) .'</span></td>
                                    <td>'. cbHtml($account['clients'] ?? $lang['mdash']) .'</td>
                                    <td>'. cbHtml( is_null($account['lastLogin']) ? $lang['mdash'] : date($_SESSION['dateFormat'], strtotime($account['lastLogin'])) ) .'</td>
                                </tr>'."\n";
}
unset($account);

?>
                            </table>
                        </div>
<?php } ?>
<?php if( !is_null($pagination) ) { ?>
                        <div class="card-footer card-footer-pagination">
                            <div class="col first"></div>
                            <div class="col">
<?php echo $pagination; ?>
                            </div>
                        </div>
<?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
