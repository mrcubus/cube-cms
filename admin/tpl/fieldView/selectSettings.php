<?php /* Reiter "Einstellungen", Feldtyp Auswahl: lesen */ ?>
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
                                                        <span class="toggle-read<?php if( isset($field['emptyOption']) && $field['emptyOption'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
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
                                                        <span class="toggle-read<?php if( isset($field['selectAllOption']) && $field['selectAllOption'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['selectItems']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
<?php if( !empty($field['selectItems']) ) { ?>
                                                    <ul class="system-list">
<?php foreach( explode("\n", $field['selectItems']) as $line ) { echo '                                                        <li>'. cbHtml($line) ."</li>\n"; } ?>
                                                    </ul>
<?php }

unset($line);

?>
                                                </div>
                                            </div>
                                        </div>
