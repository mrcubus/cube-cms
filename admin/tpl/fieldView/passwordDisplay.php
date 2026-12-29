<?php /* Reiter "Darstellung", Feldtyp Passwort: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['width']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['width']) ) { echo cbHtml( number_format($field['width'], 0, $lang['decPoint'], $lang['thousandsSep']) ) .' '. ( ( $field['widthUnit'] == 'px' ) ? $lang['pixel'] : $lang['percent'] ); } ?></p>
                                                </div>
                                            </div>
                                        </div>
