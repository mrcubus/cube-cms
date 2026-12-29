<?php

/* Reiter "Anfrage", Feldtyp Aktion: bearbeiten */

$action = is_array($field['action'] ?? null) ? $field['action'] : [];

?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_actionUrl"><?php echo cbHtml($lang['fieldAction']['url']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[action][url]" id="_actionUrl" value="<?php echo cbHtml($action['url'] ?? ''); ?>" placeholder="https://">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_actionMethod"><?php echo cbHtml($lang['fieldAction']['method']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[action][method]" id="_actionMethod">
                                            <option value="POST"<?php if( ( $action['method'] ?? 'POST' ) == 'POST' ) { echo ' selected'; } ?>>POST (JSON)</option>
                                            <option value="GET"<?php if( ( $action['method'] ?? '' ) == 'GET' ) { echo ' selected'; } ?>>GET</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_actionHeaders"><?php echo cbHtml($lang['fieldAction']['headers']); ?></label><p><?php echo cbHtml($lang['fieldAction']['headersNote']); ?></p></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" name="field[action][headers]" id="_actionHeaders" rows="3"><?php echo cbHtml( implode("\n", $action['headers'] ?? []) ); ?></textarea>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_actionTimeout"><?php echo cbHtml($lang['fieldAction']['timeout']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 175px">
                                            <input class="form-input" type="text" name="field[action][timeout]" id="_actionTimeout" value="<?php echo cbHtml($action['timeout'] ?? 10); ?>">
                                            <label for="_actionTimeout" class="card-content-group-suffix"><?php echo cbHtml($lang['fieldAction']['seconds']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['sourceFields']); ?></span><p><?php echo cbHtml($lang['fieldAction']['sourceFieldsNote']); ?></p></div>
                                    <div class="card-content">
<?php if( empty($choices->action) ) { ?>
                                        <div class="card-plaintext"><p><?php echo cbHtml($lang['fieldAction']['noFields']); ?></p></div>
<?php } else { ?>
                                        <div class="card-content-checkbox">
<?php foreach( $choices->action as $actionFieldId => $actionField ) { ?>
                                            <label for="_source-<?php echo $actionFieldId; ?>">
                                                <input class="form-checkbox" type="checkbox" name="field[action][sourceFields][]" id="_source-<?php echo $actionFieldId; ?>" value="<?php echo $actionFieldId; ?>"<?php if( in_array( $actionFieldId, $action['sourceFields'] ?? [] ) ) { echo ' checked'; } ?>>
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($actionField['label']); ?> <code><?php echo cbHtml($actionField['fieldname']); ?></code></span></span>
                                            </label>
<?php } ?>
                                        </div>
<?php } ?>
                                    </div>
                                </div>
