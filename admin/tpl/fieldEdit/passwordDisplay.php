<?php /* Reiter "Darstellung", Feldtyp Passwort: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_width"><?php echo cbHtml($lang['label']['width']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div style="width: 100px">
                                                <input class="form-input" type="text" name="field[width]" id="_width" value="<?php echo cbHtml($field['width']); ?>">
                                            </div>
                                            <div>
                                                <select class="form-select" name="field[widthUnit]" id="_widthUnit" aria-label="<?php echo cbHtml($lang['label']['width'] .': '. $lang['aria']['unit']); ?>">
                                                    <option value="percent"<?php if( $field['widthUnit'] == 'percent' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['percent']); ?></option>
                                                    <option value="px"<?php if( $field['widthUnit'] == 'px' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['pixel']); ?></option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
