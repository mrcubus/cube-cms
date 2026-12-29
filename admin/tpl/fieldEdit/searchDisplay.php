<?php /* Reiter "Darstellung", Feldtyp SERP: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_serpTitle"><?php echo cbHtml($lang['label']['serpTitle']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[serpTitle]" id="_serpTitle">
<?php foreach( $choices->serp as $fieldId => $fieldLabel ) { ?>
                                            <option value="<?php echo $fieldId; ?>"<?php if( isset($field['serpTitle']) && $field['serpTitle'] == $fieldId ) { echo ' selected'; } ?>><?php echo cbHtml($fieldLabel); ?></option>
<?php }

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_serpDescription"><?php echo cbHtml($lang['label']['serpDescription']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[serpDescription]" id="_serpDescription">
<?php foreach( $choices->serp as $fieldId => $fieldLabel ) { ?>
                                            <option value="<?php echo $fieldId; ?>"<?php if( isset($field['serpDescription']) && $field['serpDescription'] == $fieldId ) { echo ' selected'; } ?>><?php echo cbHtml($fieldLabel); ?></option>
<?php }

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_richSnippet"><?php echo cbHtml($lang['label']['richSnippet']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_richSnippet">
                                                <input class="form-toggle" type="checkbox" name="field[richSnippet]" id="_richSnippet" value="1"<?php if( isset($field['richSnippet']) && $field['richSnippet'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
