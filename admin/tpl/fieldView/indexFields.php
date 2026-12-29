<?php /* Reiter "Index", Feldtyp Index: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['indexFields']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-checkbox">
<?php foreach( $choices->index as $fieldId => $fieldLabel ) { ?>
                                                    <span class="label">
                                                        <span class="checkbox-read<?php if( !empty($field['index']) && in_array( $fieldId, $field['index'] ) ) { echo ' checked'; } ?>"></span>
                                                        <span class="outer">
                                                            <span class="form-check-label"><?php echo cbHtml($fieldLabel); ?></span>
                                                        </span>
                                                    </span>
<?php }

unset($fieldId);
unset($fieldLabel);

?>
                                                </div>
                                            </div>
                                        </div>
