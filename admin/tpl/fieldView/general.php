<?php /* Reiter "Allgemein", alle Feldtypen: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['type']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><span class="badge badge-<?php
echo cbFieldBadgeColor($type) .' badge-field-'. $type;

?>"><?php echo cbHtml($lang['field']['type'][$type]); ?></span></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['fieldname']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($field['fieldname']); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['label']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($field['label']); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php if( !in_array($type, ['headline', 'note']) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['displayLabel']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($lang['field']['displayLabel'][$field['displayLabel']]); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( !in_array($field['fieldname'], ['changedBy', 'createdBy']) && !in_array($type, ['headline', 'note']) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['note']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo str_replace("\n", "<br>", cbHtml($field['note']) ); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( $type == 'note' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['staticText']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !is_null($field['note']) ? strip_tags($field['note'], '<strong><b><em><i><p><a><ul><ol><li>') : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['comment']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo str_replace("\n", "<br>", cbHtml($field['comment']) ); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php if( !in_array( $type, ['headline', 'index', 'note', 'thumbnail'] ) ) {

include_once C_BACKEND_PATH .'function/function.cbFieldHelpHtml.php';

?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['help']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext card-help-text">
                                                    <?php echo cbFieldHelpHtml($field['help'] ?? null); ?>

                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( $type != 'action' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['viewMask']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( $field['view'] === true ) ? $lang['field']['show2'] : $lang['field']['hide2']; ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline<?php if( $field['view'] === false ) { echo ' x'; } ?>">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['hideEmpty']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( $field['hideEmpty'] === true ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( !in_array( $type, ['index', 'thumbnail'] ) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['editMask']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( $field['edit'] === TRUE ) ? $lang['field']['show2'] : $lang['field']['hide2']; ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php if( !in_array($type, ['action', 'headline', 'note', 'search']) && !in_array($field['fieldname'], ['created', 'createdBy', 'changed', 'changedBy', 'cachedrop']) ) { ?>
                                        <div class="card-field card-field-inline<?php if( $field['edit'] === false ) { echo ' x'; } ?>">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['readonly']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( $field['readonly'] === true ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php }
} ?>
