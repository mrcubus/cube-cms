<?php /* Reiter "Wasserzeichen", Feldtyp Thumbnail: bearbeiten */ ?>
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['watermark']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <div class="label">
                                                <span class="toggle-read<?php if( $field['watermark'] === TRUE ) { echo ' checked'; } ?>"></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
<?php } else { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_watermark"><?php echo cbHtml($lang['label']['watermark']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_watermark">
                                                <input class="form-toggle" type="checkbox" name="field[watermark]" id="_watermark" value="1"<?php if( $field['watermark'] === TRUE ) { echo ' checked'; } ?><?php echo cbPart('showWhen', ['._watermark' => ['1']]); ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
<?php if( !empty($field['watermarkFile']) ) { ?>
                                <div class="card-field card-field-inline _watermark">
                                    <div class="card-label required"><label for="_watermarkFile"><?php echo cbHtml($lang['label']['watermarkFile']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-thumbnail">
                                            <img src="<?php echo cbHtml(C_MEDIA_URL . $field['watermarkFile']); ?>" alt="">
                                            <div class="size"><span>90 &times; 678 Pixel</span></div>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline _watermark<?php if( !isset($field['watermark']) || $field['watermark'] !== TRUE ) { echo ' x'; } ?>">
<?php if( empty($field['watermarkFile']) ) { ?>
                                    <div class="card-label required"><label for="_watermarkFile"><?php echo cbHtml($lang['label']['watermarkFile']); ?></label></div>
<?php } else { ?>
                                    <div class="card-label"></div>
<?php } ?>
                                    <div class="card-content">
                                        <div class="uploadfile"<?php echo cbPart('fileName'); ?>>
                                            <input type="file" name="field[watermarkFile]" id="_watermarkFile">
                                            <div class="fake-table _watermarkFile-wrapper">
                                                <label for="_watermarkFile" class="fake-cell fake-field"><span></span><button type="button" class="x"><?php echo cbHtml($lang['field']['removeSelectedFile']); ?></button></label>
                                                <div class="fake-cell"><label for="_watermarkFile" class="button"><?php echo cbHtml($lang['field']['selectFile']); ?></label></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _watermark<?php if( !isset($field['watermark']) || $field['watermark'] !== TRUE ) { echo ' x'; } ?>">
                                    <div class="card-label required"><label for="_watermarkX"><?php echo cbHtml($lang['label']['watermarkPosition']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div>
                                                <select class="form-select form-select-fit" name="field[watermarkX]" id="_watermarkX" style="width: 120px">
                                                    <option value="left"<?php if( $field['watermarkX'] == 'left' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['watermarkX']['left']); ?></option>
                                                    <option value="center"<?php if( $field['watermarkX'] == 'center' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['watermarkX']['center']); ?></option>
                                                    <option value="right"<?php if( $field['watermarkX'] == 'right' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['watermarkX']['right']); ?></option>
                                                </select>
                                            </div>
                                            <div>
                                                <select class="form-select form-select-fit" name="field[watermarkY]" id="_watermarkY" aria-label="<?php echo cbHtml($lang['label']['watermarkPosition']); ?>">
                                                    <option value="bottom"<?php if( $field['watermarkY'] == 'bottom' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['watermarkY']['bottom']); ?></option>
                                                    <option value="middle"<?php if( $field['watermarkY'] == 'middle' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['watermarkY']['middle']); ?></option>
                                                    <option value="top"<?php if( $field['watermarkY'] == 'top' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['watermarkY']['top']); ?></option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _watermark<?php if( !isset($field['watermark']) || $field['watermark'] !== TRUE ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_watermarkPadding"><?php echo cbHtml($lang['label']['watermarkPadding']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 150px">
                                            <input class="form-input" type="text" name="field[watermarkPadding]" id="_watermarkPadding" value="<?php echo cbHtml($field['watermarkPadding']); ?>">
                                            <label for="_watermarkPadding" class="card-content-group-suffix"><?php echo cbHtml($lang['pixel']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _watermark<?php if( !isset($field['watermark']) || $field['watermark'] !== TRUE ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_watermarkDimensionMax"><?php echo cbHtml($lang['label']['watermarkDimensionMax']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div>
                                                <input class="form-input" type="text" name="field[watermarkDimensionMax]" id="_watermarkDimensionMax" value="<?php echo cbHtml($field['watermarkDimensionMax']); ?>">
                                            </div>
                                            <div>
                                                <select class="form-select form-select-fit" name="field[watermarkDimensionMaxUnit]" id="_watermarkDimensionMaxUnit" aria-label="<?php echo cbHtml($lang['label']['watermarkDimensionMax'] .': '. $lang['aria']['unit']); ?>">
                                                    <option value="percent"<?php if( $field['watermarkDimensionMaxUnit'] == 'percent' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['percent']); ?></option>
                                                    <option value="px"<?php if( $field['watermarkDimensionMaxUnit'] == 'px' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['pixel']); ?></option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
