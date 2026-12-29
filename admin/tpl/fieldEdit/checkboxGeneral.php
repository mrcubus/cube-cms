<?php /* Reiter "Allgemein", Feldtyp Checkbox: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_default"><?php echo cbHtml($lang['label']['default']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_default">
                                                <input class="form-toggle" type="checkbox" name="field[default]" id="_default" value="1"<?php if( $field['default'] === true ) { echo ' checked'; } ?>>
                                                <span class="outer">
                                                    <span class="form-check-label"><?php echo cbHtml($lang['field']['checked']); ?></span>
                                                </span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
