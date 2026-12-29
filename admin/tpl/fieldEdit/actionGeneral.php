<?php

/* Reiter "Allgemein", Feldtyp Aktion: bearbeiten */

$action = is_array($field['action'] ?? null) ? $field['action'] : [];

?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_buttonLabel"><?php echo cbHtml($lang['fieldAction']['buttonLabel']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[action][buttonLabel]" id="_buttonLabel" value="<?php echo cbHtml($action['buttonLabel'] ?? ''); ?>" placeholder="<?php echo cbHtml($field['label']); ?>">
                                    </div>
                                </div>
