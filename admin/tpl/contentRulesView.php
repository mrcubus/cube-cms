<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub($zone, $navSub['headline'], $navSub['items'], null, null);

?>
    <div class="page">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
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
<?php if( !empty($errors) ) { ?>
        <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '            <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. cbHtml($error) ."</span></li>\n";
}

?>
        </ul>
<?php } ?>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
<?php if( $rows ) { ?>
                        <div class="card-table">
                            <table>
                                <tr>
                                    <th class="start"><span><?php echo cbHtml($lang['table']['status']); ?></span></th>
                                    <th class="main-cell"><span><?php echo cbHtml($lang['table']['field']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['rule']); ?></span></th>
                                    <th><span><?php echo cbHtml($lang['table']['ruleUseOn']); ?></span></th>
                                    <th class="end"><span><?php echo cbHtml($lang['table']['mode']); ?></span></th>
                                </tr>
<?php

foreach( $rows as $value )
{
    echo '                                <tr>
                                    <td>
                                        <span class="toggle-read'. ( $value['status'] == 'active' ? ' checked': '' ) .'"></span>
                                    </td>
                                    <td class="text"><a href="'. C_BACKEND_URL .'fields/?'. cbBuildQuery(['id' => $value['fieldId']]) .'">'. cbHtml($value['fieldLabel']) .'</a></td>
                                    <td><a href="'. C_BACKEND_URL .'rule/?'. cbBuildQuery(['id' => $value['ruleId']]) .'" class="badge badge-';

    if( $value['ruleStatus'] == 'active' ) {
        echo 'green">'. cbHtml($value['ruleName']);
    } else {
        echo 'lightgrey">'. cbHtml($value['ruleName']);
    }

    echo '</a></td>
                                    <td>'. cbHtml($lang['rule']['apply'][$value['apply']]) .'</td>
                                    <td xclass="end">'. cbHtml($lang['rule']['mode'][$value['mode']]) .'</td>
                                </tr>'."\n";
}

?>
                            </table>
                        </div>
<?php } else { ?>
                        <div class="page-empty">
                            <div class="page-empty-img">
                                <?php echo trim(cbRenderSvg(C_BACKEND_PATH .'img/empty.svg')); ?>
                            </div>
                            <p><?php echo cbHtml($lang['emptyContainer']); ?></p>
                        </div>
<?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
