<?php /* Reiter "Validierung", alle Feldtypen: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['notEmpty']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['notEmpty']) && $field['notEmpty'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php if( in_array( $type, ['coordinates', 'date', 'float', 'integer', 'text', 'upload'] ) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['unique']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['unique']) && $field['unique'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( in_array( $type, ['float', 'integer'] ) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['valueMin']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($field['valueMin']); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['valueMax']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($field['valueMax']); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( in_array( $type, ['password', 'text'] ) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['minLength']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['lengthMin']) ) { echo cbHtml( number_format($field['lengthMin'], 0, $lang['decPoint'], $lang['thousandsSep']) ) .' '. ( ( $field['lengthMin'] > 1 ) ? $lang['characters'] : $lang['character'] ); } ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['maxLength']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['lengthMax']) ) { echo cbHtml( number_format($field['lengthMax'], 0, $lang['decPoint'], $lang['thousandsSep']) ) .' '. ( ( $field['lengthMax'] > 1 ) ? $lang['characters'] : $lang['character'] ); } ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( in_array( $type, ['link', 'relation', 'select'] ) && !in_array( $field['fieldname'], ['template', 'workflow'] ) && $field['fieldname'] != 'parent' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['itemsMin']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['itemsMin']) ? cbHtml( number_format($field['itemsMin'], 0, $lang['decPoint'], $lang['thousandsSep']) ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['itemsMax']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['itemsMax']) ? cbHtml( number_format($field['itemsMax'], 0, $lang['decPoint'], $lang['thousandsSep']) ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php

if( $type === 'upload' ) {
    include __DIR__ .'/uploadValidation.php';
}

?>
<?php if( in_array( $type, ['float', 'integer', 'password', 'text'] ) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['regex']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['regex']) ) { echo cbHtml($field['regex']); } ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
