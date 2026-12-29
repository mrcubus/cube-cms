<?php /* Reiter "Allgemein", Feldtyp Datum/Zeit: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_time"><?php echo cbHtml($lang['label']['time']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_time">
                                                <input class="form-toggle" type="checkbox" name="field[time]" id="_time" value="1"<?php if( $field['time'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
