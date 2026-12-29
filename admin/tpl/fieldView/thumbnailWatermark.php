<?php /* Reiter "Wasserzeichen", Feldtyp Thumbnail: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['watermark']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['watermark']) && $field['watermark'] === true ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php if( $field['watermark'] === true ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['watermarkFile']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <div class="card-thumbnail">
                                                        <img src="<?php echo cbHtml(C_MEDIA_URL . $field['watermarkFile']); ?>" alt="">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['watermarkPosition']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($lang['field']['watermarkX'][$field['watermarkX']] .' / '. $lang['field']['watermarkY'][$field['watermarkY']]); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['watermarkPadding']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['watermarkPadding']) ) { echo cbHtml( number_format($field['watermarkPadding'], 0, $lang['decPoint'], $lang['thousandsSep']) ) .' '. $lang['pixel']; } ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['watermarkDimensionMax']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['watermarkDimensionMax']) ) { echo cbHtml( number_format($field['watermarkDimensionMax'], 0, $lang['decPoint'], $lang['thousandsSep']) ) .' '. ( ( $field['watermarkDimensionMaxUnit'] == 'px' ) ? $lang['pixel'] : $lang['percent'] ); } ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
