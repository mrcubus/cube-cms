<?php /* Reiter "Darstellung", Feldtyp Float, Integer und Text: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['width']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['width']) ) { echo cbHtml( number_format($field['width'], 0, $lang['decPoint'], $lang['thousandsSep']) ) .' '. ( ( $field['widthUnit'] == 'px' ) ? $lang['pixel'] : $lang['percent'] ); } ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php

// Float -------------------------------------------------------------------------------------------
if( $type == 'float' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['decimalsView']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( $field['decimalsView'] != '' ) ? '<p>'. cbHtml($field['decimalsView']) .'</p>' : ''; ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['decimalsEdit']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( $field['decimalsEdit'] != '' ) ? '<p>'. cbHtml($field['decimalsEdit']) .'</p>' : ''; ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php }

// Float, Integer ----------------------------------------------------------------------------------
if( in_array( $type, ['float', 'integer'] ) ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['overviewDisplay']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml( $field['mode'] == 'percent' ? $lang['field']['mode']['percent'] : $lang['field']['mode']['number'] ); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php }

// Text --------------------------------------------------------------------------------------------
if( $type == 'text' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['height']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['height']) ) { echo cbHtml( number_format($field['height'], 0, $lang['decPoint'], $lang['thousandsSep']) ) .' '. ( ( $field['heightUnit'] == 'px' ) ? $lang['pixel'] : ( ( $field['height'] > 1 ) ? $lang['lines'] : $lang['line'] ) ); } ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['placeholder']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( $field['placeholder'] != '' ) ? cbHtml($field['placeholder']) : ''; ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['prefix']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( $field['prefix'] != '' ) ? cbHtml($field['prefix']) : ''; ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['suffix']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( $field['suffix'] != '' ) ? cbHtml($field['suffix']) : ''; ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['mask']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( $field['mask'] != '' ) ? cbHtml($field['mask']) : ''; ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php

// Text --------------------------------------------------------------------------------------------
if( $type == 'text' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['showAsCode']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['code']) && $field['code'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['rte']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['rte']) && $field['rte'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['autolink']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['autolink']) && $field['autolink'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
