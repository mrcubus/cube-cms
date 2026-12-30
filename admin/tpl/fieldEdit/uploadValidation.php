<?php /* Reiter "Validierung", Feldtyp Upload: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_filesizeMin"><?php echo cbHtml($lang['label']['filesizeMin']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div style="width: 90px">
                                                <input class="form-input" type="text" name="field[filesizeMin]" id="_filesizeMin" value="<?php echo cbHtml($field['filesizeMin']); ?>">
                                            </div>
                                            <div>
                                                <select class="form-select form-select-fit" name="field[filesizeMinUnit]" id="_filesizeMinUnit" aria-label="<?php echo cbHtml($lang['label']['filesizeMin'] .': '. $lang['aria']['unit']); ?>">
                                                    <option value="byte"<?php if( isset($field['filesizeMinUnit']) && $field['filesizeMinUnit'] == 'byte' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['byte']); ?></option>
                                                    <option value="kb"<?php if( isset($field['filesizeMinUnit']) && $field['filesizeMinUnit'] == 'kb' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['kbyte']); ?></option>
                                                    <option value="mb"<?php if( isset($field['filesizeMinUnit']) && $field['filesizeMinUnit'] == 'mb' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['mbyte']); ?></option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_filesizeMax"><?php echo cbHtml($lang['label']['filesizeMax']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div style="width: 90px">
                                                <input class="form-input" type="text" name="field[filesizeMax]" id="_filesizeMax" value="<?php echo cbHtml($field['filesizeMax']); ?>">
                                            </div>
                                            <div>
                                                <select class="form-select form-select-fit" name="field[filesizeMaxUnit]" id="_filesizeMaxUnit" aria-label="<?php echo cbHtml($lang['label']['filesizeMax'] .': '. $lang['aria']['unit']); ?>">
                                                    <option value="byte"<?php if( isset($field['filesizeMaxUnit']) && $field['filesizeMaxUnit'] == 'byte' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['byte']); ?></option>
                                                    <option value="kb"<?php if( isset($field['filesizeMaxUnit']) && $field['filesizeMaxUnit'] == 'kb' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['kbyte']); ?></option>
                                                    <option value="mb"<?php if( isset($field['filesizeMaxUnit']) && $field['filesizeMaxUnit'] == 'mb' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['mbyte']); ?></option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_widthMin"><?php echo cbHtml($lang['label']['widthMin']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 150px">
                                            <input type="text" name="field[widthMin]" id="_widthMin" value="<?php echo cbHtml($field['widthMin']); ?>">
                                            <label for="_widthMin" class="card-content-group-suffix"><?php echo cbHtml($lang['pixel']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_widthMax"><?php echo cbHtml($lang['label']['widthMax']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 150px">
                                            <input type="text" name="field[widthMax]" id="_widthMax" value="<?php echo cbHtml($field['widthMax']); ?>">
                                            <label for="_widthMax" class="card-content-group-suffix"><?php echo cbHtml($lang['pixel']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_heightMin"><?php echo cbHtml($lang['label']['heightMin']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 150px">
                                            <input type="text" name="field[heightMin]" id="_heightMin" value="<?php echo cbHtml($field['heightMin']); ?>">
                                            <label for="_heightMin" class="card-content-group-suffix"><?php echo cbHtml($lang['pixel']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_heightMax"><?php echo cbHtml($lang['label']['heightMax']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 150px">
                                            <input type="text" name="field[heightMax]" id="_heightMax" value="<?php echo cbHtml($field['heightMax']); ?>">
                                            <label for="_heightMax" class="card-content-group-suffix"><?php echo cbHtml($lang['pixel']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_filetypeAllowed"><?php echo cbHtml($lang['label']['filetypeAllowed']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[filetypeAllowed]" id="_filetypeAllowed" value="<?php echo cbHtml($field['filetypeAllowed']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_filetypeForbidden"><?php echo cbHtml($lang['label']['filetypeForbidden']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[filetypeForbidden]" id="_filetypeForbidden" value="<?php echo cbHtml($field['filetypeForbidden']); ?>">
                                    </div>
                                </div>
