<?php

/* Reiter "Anfrage", Feldtyp Aktion: lesen */

$action = is_array($field['action'] ?? null) ? $field['action'] : [];

?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['url']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><code><?php echo cbHtml($action['url'] ?? ''); ?></code></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['method']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($action['method'] ?? 'POST'); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['headers']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php

// Nur die Header-Namen anzeigen, Werte können Zugangsdaten enthalten
$headerNames = [];
foreach( $action['headers'] ?? [] as $header ) {
    $headerNames[] = cbHtml( trim( strstr($header, ':', true) ) ) .': …';
}
echo implode('<br>', $headerNames);

?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['timeout']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml( ( $action['timeout'] ?? 10 ) .' '. $lang['fieldAction']['seconds'] ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['sourceFields']); ?></span></div>
                                            <div class="card-content">
<?php if( empty($choices->action) ) { ?>
                                                <div class="card-plaintext"><p><?php echo cbHtml($lang['fieldAction']['noFields']); ?></p></div>
<?php } else { ?>
                                                <div class="card-content-checkbox">
<?php foreach( $choices->action as $actionFieldId => $actionField ) { ?>
                                                    <span class="label">
                                                        <span class="checkbox-read<?php if( in_array( $actionFieldId, $action['sourceFields'] ?? [] ) ) { echo ' checked'; } ?>"></span>
                                                        <span class="outer"><span class="form-check-label"><?php echo cbHtml($actionField['label']); ?> <code><?php echo cbHtml($actionField['fieldname']); ?></code></span></span>
                                                    </span>
<?php } ?>
                                                </div>
<?php } ?>
                                            </div>
                                        </div>
