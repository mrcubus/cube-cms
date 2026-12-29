<?php /* Reiter "Einstellungen", Feldtyp Relation: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['targetContainer']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php

if( isset($choices->visible[$field['containers'][0]]) ) {
    echo '<a href="'. C_BACKEND_URL . $targetContainerZone .'/?'. cbBuildQuery(['container' => $field['containers'][0]]) .'">'. cbHtml($choices->all[$field['containers'][0]]['title'] ?? '') .'</a>';
} else {
    echo cbHtml($choices->all[$field['containers'][0]]['title'] ?? '');
}

if( $container->id == $field['containers'][0] ) {
    echo ' '. $lang['field']['selfRelation'];
}

?></p>
                                                </div>
                                            </div>
                                        </div>
<?php if( $container->id != $field['containers'][0] ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['targetFieldname']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($field['targetFieldname']); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['targetLabel']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($field['targetLabel']); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['inputMask']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($lang['field']['mode'][$field['mode']]); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php if( $field['mode'] == 'select' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['emptyOption']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['emptyOption']) && $field['emptyOption'] === true ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( $field['mode'] != 'embed' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['subfield']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
<?php

if( !is_null($field['subfield']) )
{
    echo '                                                    <p>';

    if( isset($choices->visible[$field['subfield']['containerId']]) ) {
        echo '<a href="'. C_BACKEND_URL .'fields/?'. cbBuildQuery(['id' => $field['subfield']['id']]) .'">'. cbHtml($field['subfield']['label']) .'</a> ('. cbHtml($field['subfield']['fieldname']) .')';
    } else {
        echo cbHtml($field['subfield']['label']) .' ('. cbHtml($field['subfield']['fieldname']) .')';
    }

    echo "</p>\n";
}

?>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( $field['mode'] == 'checkbox' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['selectAllOption']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['selectAllOption']) && $field['selectAllOption'] === true ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( in_array($field['mode'], ['embed', 'lookup'] ) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['sortable']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <span class="label">
                                                        <span class="toggle-read<?php if( isset($field['sortable']) && $field['sortable'] === true ) { echo ' checked'; } ?>"></span>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( $field['mode'] == 'embed' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['inherit']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['inherit']) && $field['inherit'] === true ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
