<?php /* Reiter "Index", Feldtyp Index: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_index"><?php echo cbHtml($lang['label']['indexFields']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox _index">
                                            <label for="_index">
                                                <input class="form-checkbox" data-cb="checkAll" id="_index" name="checkbox[index][]" type="checkbox" value="all">
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['label']['selectAllOption']); ?></span></span>
                                            </label>
                                            <div class="all"></div>
<?php foreach( $choices->index as $key => $value ) { ?>
                                            <label for="_index-<?php echo cbHtml($key); ?>">
                                                <input class="form-checkbox" type="checkbox" name="field[index][]" id="_index-<?php echo cbHtml($key); ?>" value="<?php echo cbHtml($key); ?>"<?php if( is_array($field['index']) && in_array( $key, $field['index'] ) ) echo ' checked'; ?>>
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($value); ?></span></span>
                                            </label>
<?php }

unset($key);
unset($value);

?>
                                        </div>
                                    </div>
                                </div>
