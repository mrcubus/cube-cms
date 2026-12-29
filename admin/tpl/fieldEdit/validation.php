<?php /* Reiter "Validierung", alle Feldtypen: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
<?php if( isset($system) && in_array( $system, ['file', 'url'] ) && in_array( $field['fieldname'], ['file', 'url'] ) ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['notEmpty']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <div class="label">
                                                <span class="toggle-read checked"></span>
                                            </div>
<?php } else { ?>
                                    <div class="card-label"><label for="_notEmpty"><?php echo cbHtml($lang['label']['notEmpty']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_notEmpty">
                                                <input class="form-toggle" type="checkbox" name="field[notEmpty]" id="_notEmpty" value="1"<?php if( $field['notEmpty'] === true ) { echo ' checked'; } ?>>
                                            </label>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
<?php if( in_array( $type, ['coordinates', 'date', 'float', 'integer', 'text', 'upload'] ) ) { ?>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'url' && isset($system) && $system == 'url' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['unique']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <span class="label">
                                                <span class="toggle-read checked"></span>
                                            </span>
<?php } else { ?>
                                    <div class="card-label"><label for="_unique"><?php echo cbHtml($lang['label']['unique']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_unique">
                                                <input class="form-toggle" type="checkbox" name="field[unique]" id="_unique" value="1"<?php if( $field['unique'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( in_array( $type, ['float', 'integer'] ) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_valueMin"><?php echo cbHtml($lang['label']['valueMin']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[valueMin]" id="_valueMin" style="width: 150px" value="<?php echo cbHtml($field['valueMin']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_valueMax"><?php echo cbHtml($lang['label']['valueMax']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[valueMax]" id="_valueMax" style="width: 150px" value="<?php echo cbHtml($field['valueMax']); ?>">
                                    </div>
                                </div>
<?php } ?>
<?php if( in_array( $type, ['password', 'text'] ) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_lengthMin"><?php echo cbHtml($lang['label']['minLength']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 200px">
                                            <input class="form-input" type="text" name="field[lengthMin]" id="_lengthMin" value="<?php echo cbHtml($field['lengthMin']); ?>">
                                            <label for="_lengthMin" class="card-content-group-suffix"><?php echo cbHtml($lang['label']['characters']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_lengthMax"><?php echo cbHtml($lang['label']['maxLength']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 200px">
                                            <input class="form-input" type="text" name="field[lengthMax]" id="_lengthMax" value="<?php echo cbHtml($field['lengthMax']); ?>">
                                            <label for="_lengthMax" class="card-content-group-suffix"><?php echo cbHtml($lang['label']['characters']); ?></label>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( in_array( $type, ['float', 'integer', 'password', 'text'] ) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_regex"><?php echo cbHtml($lang['label']['regex']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[regex]" id="_regex" value="<?php echo cbHtml($field['regex']); ?>">
                                    </div>
                                </div>
<?php } ?>
<?php if( in_array( $type, ['link', 'relation', 'select'] ) && !in_array( $field['fieldname'], ['template', 'workflow'] ) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_itemsMin"><?php echo cbHtml($lang['label']['itemsMin']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[itemsMin]" id="_itemsMin" style="width: 150px" value="<?php echo cbHtml($field['itemsMin']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_itemsMax"><?php echo cbHtml($lang['label']['itemsMax']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[itemsMax]" id="_itemsMax" style="width: 150px" value="<?php echo cbHtml($field['itemsMax']); ?>">
                                    </div>
                                </div>
<?php } ?>
<?php

if( $type === 'upload' ) {
    include __DIR__ .'/uploadValidation.php';
}
