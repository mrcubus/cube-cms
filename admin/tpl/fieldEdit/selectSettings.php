<?php /* Reiter "Einstellungen", Feldtyp Auswahl: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_mode"><?php echo cbHtml($lang['label']['inputMask']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[mode]" id="_mode"<?php echo $modeSwitch; ?>>
<?php

$inputMask = cbSortAlphabet([
    'select' => $lang['field']['mode']['select'],
    'radio' => $lang['field']['mode']['radio'],
    'checkbox' => $lang['field']['mode']['checkbox']
]);

foreach( $inputMask as $key => $value ) {
    echo '                                                    <option value="'. $key .'"'. ( $key == $field['mode'] ? ' selected' : '' ) .'>'. $value ."</option>\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _emptyOption<?php if( $field['mode'] != 'select' ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_emptyOption"><?php echo cbHtml($lang['label']['emptyOption']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_emptyOption">
                                                <input class="form-toggle" type="checkbox" name="field[emptyOption]" id="_emptyOption" value="1"<?php if( $field['emptyOption'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _selectAllOption<?php if( $field['mode'] != 'checkbox' ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_selectAllOption"><?php echo cbHtml($lang['label']['selectAllOption']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_selectAllOption">
                                                <input class="form-toggle" type="checkbox" name="field[selectAllOption]" id="_selectAllOption" value="1"<?php if( $field['selectAllOption'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_selectItems"><?php echo cbHtml($lang['label']['selectItems']); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" name="field[selectItems]" id="_selectItems" rows="10"><?php echo cbHtml($field['selectItems']); ?></textarea>
                                    </div>
                                </div>
