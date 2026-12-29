<?php /* Reiter "Karte", Feldtyp Koordinaten: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['showMap']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['showMap']) && $field['showMap'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php if( $field['showMap'] === true ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['width']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['width']) ? cbHtml( number_format($field['width'], 0, $lang['decPoint'], $lang['thousandsSep']) .' '. ( ( $field['widthUnit'] == 'px' ) ? $lang['pixel'] : $lang['percent'] ) ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['height']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['height']) ? cbHtml( number_format($field['height'], 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang['pixel'] ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['mapType']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($lang['field'][$field['mapType']]); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['zoomLevel']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml( ( !in_array( $field['zoom'], [0, 22] ) ) ? $field['zoom'] : ( ( $field['zoom'] == 0 ) ? $lang['field']['zoomSmall'] : $lang['field']['zoomLarge'] ) ) ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
