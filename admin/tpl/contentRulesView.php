<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub($zone, $navSub['headline'], $navSub['items']);

?>
    <div class="page">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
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
