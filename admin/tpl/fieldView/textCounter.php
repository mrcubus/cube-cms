<?php /* Reiter "Zähler", Feldtyp Text: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['counter']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['counter']) && $field['counter'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php if( isset($field['counter']) && $field['counter'] === true ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['counterMin']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['counterMin']) ) { echo cbHtml( number_format($field['counterMin'], 0, $lang['decPoint'], $lang['thousandsSep']) ) .' '. ( ( $field['counterMin'] > 1 ) ? $lang['characters'] : $lang['character'] ); } ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['counterMax']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['counterMax']) ) { echo cbHtml( number_format($field['counterMax'], 0, $lang['decPoint'], $lang['thousandsSep']) ) .' '. ( ( $field['counterMax'] > 1 ) ? $lang['characters'] : $lang['character'] ); } ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
