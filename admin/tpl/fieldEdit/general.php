<?php /* Reiter "Allgemein", alle Feldtypen: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['type']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><span class="badge badge-<?php
echo cbFieldBadgeColor($type) .' badge-field-'. $type;

?>"><?php echo cbHtml($lang['field']['type'][$type]); ?></span></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
<?php if( $field['reserved'] === TRUE && in_array( $field['fieldname'], ['cachedrop', 'changed', 'changedBy', 'created', 'createdBy', 'id', 'title', 'offlinedate', 'onlinedate', 'template', 'url', 'parent', 'workflow'] ) ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['fieldname']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($field['fieldname']); ?></p>
                                        </div>
                                    </div>
<?php } else { ?>
                                    <div class="card-label required"><label for="_fieldname"><?php echo cbHtml($lang['label']['fieldname']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[fieldname]" id="_fieldname" value="<?php echo cbHtml($field['fieldname']); ?>">
                                    </div>
<?php } ?>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_label"><?php echo cbHtml($lang['label']['label']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[label]" id="_label" value="<?php echo cbHtml($field['label']); ?>">
                                    </div>
                                </div>
<?php if( !in_array($type, ['headline', 'note']) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_displayLabel"><?php echo cbHtml($lang['label']['displayLabel']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[displayLabel]" id="_displayLabel">
                                            <option value="row"<?php if( $field['displayLabel'] === 'row' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['displayLabel']['row']); ?></option>
                                            <option value="col"<?php if( $field['displayLabel'] === 'col' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['displayLabel']['col']); ?></option>
                                        </select>
                                    </div>
                                </div>
<?php } ?>
<?php if( !in_array($field['fieldname'], ['changedBy', 'createdBy']) && !in_array($type, ['headline', 'note']) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_note"><?php echo cbHtml($lang['label']['note']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[note]" id="_note" value="<?php echo cbHtml($field['note']); ?>">
                                    </div>
                                </div>
<?php } ?>
<?php if( $type == 'note' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_note"><?php echo cbHtml($lang['label']['staticText']); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" name="field[note]" id="_note" rows="5"<?php echo cbPart('richText', ['text' => $lang['content']['rte']]); ?>><?php echo cbHtml($field['note']); ?></textarea>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" name="field[comment]" id="_comment" rows="10"><?php echo cbHtml($field['comment']); ?></textarea>
                                    </div>
                                </div>
<?php if( !in_array( $type, ['headline', 'index', 'note', 'thumbnail'] ) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_help"><?php echo cbHtml($lang['label']['help']); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" name="field[help]" id="_help" rows="5"<?php echo cbPart('richText', ['text' => $lang['content']['rte'], 'small' => true]); ?>><?php echo cbHtml($field['help'] ?? ''); ?></textarea>
                                    </div>
                                </div>
<?php } ?>
<?php if( $type != 'action' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_view"><?php echo cbHtml($lang['label']['viewMask']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[view]" id="_view"<?php echo cbPart('showWhen', ['._hideEmpty' => ['1']]); ?>>
                                            <option value="1"<?php if( $field['view'] === true ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['show']); ?></option>
                                            <option value="0"<?php if( $field['view'] === false ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['hide']); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _hideEmpty<?php if( $field['view'] === false ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_hideEmpty"><?php echo cbHtml($lang['label']['hideEmpty']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_hideEmpty">
                                                <input class="form-toggle" type="checkbox" name="field[hideEmpty]" id="_hideEmpty" value="1"<?php if( $field['hideEmpty'] === true ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( !in_array( $type, ['index', 'thumbnail'] ) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_edit"><?php echo cbHtml($lang['label']['editMask']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[edit]" id="_edit"<?php echo cbPart('showWhen', ['._readonly' => ['1']]); ?>>
                                            <option value="1"<?php if( $field['edit'] === true ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['show']); ?></option>
                                            <option value="0"<?php if( $field['edit'] === false ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['hide']); ?></option>
                                        </select>
                                    </div>
                                </div>
<?php if( !in_array($type, ['action', 'headline', 'note', 'search']) && !in_array($field['fieldname'], ['created', 'createdBy', 'changed', 'changedBy', 'cachedrop']) ) { ?>
                                <div class="card-field card-field-inline _readonly<?php if( $field['edit'] === false ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_readonly"><?php echo cbHtml($lang['label']['readonly']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_readonly">
                                                <input class="form-toggle" type="checkbox" name="field[readonly]" id="_readonly" value="1"<?php if( $field['readonly'] === true ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php } ?>
