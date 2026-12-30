<?php /* Reiter "Darstellung", Feldtyp Float, Integer und Text: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_width"><?php echo cbHtml($lang['label']['width']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div>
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
<?php

// Float -------------------------------------------------------------------------------------------
if( $type == 'float' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_decimalsView"><?php echo cbHtml($lang['label']['decimalsView']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_decimalsView" name="field[decimalsView]" type="text" value="<?php echo cbHtml($field['decimalsView']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_decimalsEdit"><?php echo cbHtml($lang['label']['decimalsEdit']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_decimalsEdit"  name="field[decimalsEdit]" type="text" value="<?php echo cbHtml($field['decimalsEdit']); ?>">
                                    </div>
                                </div>
<?php }

// Float, Integer ----------------------------------------------------------------------------------
if( in_array( $type, ['float', 'integer'] ) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_mode"><?php echo cbHtml($lang['label']['overviewDisplay']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[mode]" id="_mode">
                                            <option value=""<?php if( $field['mode'] != 'percent' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['mode']['number']); ?></option>
                                            <option value="percent"<?php if( $field['mode'] == 'percent' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['mode']['percent']); ?></option>
                                        </select>
                                    </div>
                                </div>
<?php }

// Text --------------------------------------------------------------------------------------------
if( $type == 'text' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_height"><?php echo cbHtml($lang['label']['height']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div>
                                                <input class="form-input" type="text" name="field[height]" id="_height" value="<?php echo cbHtml($field['height']); ?>">
                                            </div>
                                            <div>
                                                <select class="form-select" name="field[heightUnit]" id="_heightUnit" aria-label="<?php echo cbHtml($lang['label']['height'] .': '. $lang['aria']['unit']); ?>">
                                                    <option value="line"<?php if( $field['heightUnit'] == 'line' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['lines']); ?></option>
                                                    <option value="px"<?php if( $field['heightUnit'] == 'px' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['pixel']); ?></option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_placeholder"><?php echo cbHtml($lang['label']['placeholder']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[placeholder]" id="_placeholder" value="<?php echo cbHtml($field['placeholder']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_prefix"><?php echo cbHtml($lang['label']['prefix']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[prefix]" id="_prefix" value="<?php echo cbHtml($field['prefix']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_suffix"><?php echo cbHtml($lang['label']['suffix']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[suffix]" id="_suffix" value="<?php echo cbHtml($field['suffix']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_mask"><?php echo cbHtml($lang['label']['mask']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[mask]" id="_mask" value="<?php echo cbHtml($field['mask']); ?>">
                                    </div>
                                </div>
<?php

// Text --------------------------------------------------------------------------------------------
if( $type == 'text' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_code"><?php echo cbHtml($lang['label']['showAsCode']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_code">
                                                <input class="form-toggle" type="checkbox" name="field[code]" id="_code" value="1"<?php if( $field['code'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_rte"><?php echo cbHtml($lang['label']['rte']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_rte">
                                                <input class="form-toggle" type="checkbox" name="field[rte]" id="_rte" value="1"<?php if( $field['rte'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_autolink"><?php echo cbHtml($lang['label']['autolink']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_autolink">
                                                <input class="form-toggle" type="checkbox" name="field[autolink]" id="_autolink" value="1"<?php if( $field['autolink'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
