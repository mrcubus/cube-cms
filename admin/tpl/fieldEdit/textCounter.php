<?php /* Reiter "Zähler", Feldtyp Text: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_counter"><?php echo cbHtml($lang['label']['counter']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_counter">
                                                <input class="form-toggle" type="checkbox" name="field[counter]" id="_counter" value="1"<?php if( $field['counter'] === TRUE ) { echo ' checked'; } ?><?php echo cbPart('showWhen', ['._counter' => ['1']]); ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _counter<?php if( $field['counter'] === false ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_counterMin"><?php echo cbHtml($lang['label']['counterMin']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 200px">
                                            <input class="form-input" type="text" name="field[counterMin]" id="_counterMin" value="<?php echo cbHtml($field['counterMin']); ?>">
                                            <label for="_counterMin" class="card-content-group-suffix"><?php echo cbHtml($lang['label']['characters']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _counter<?php if( $field['counter'] === false ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_counterMax"><?php echo cbHtml($lang['label']['counterMax']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 200px">
                                            <input class="form-input" type="text" name="field[counterMax]" id="_counterMax" value="<?php echo cbHtml($field['counterMax']); ?>">
                                            <label for="_counterMax" class="card-content-group-suffix"><?php echo cbHtml($lang['label']['characters']); ?></label>
                                        </div>
                                    </div>
                                </div>
