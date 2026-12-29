<?php

/* Reiter "Allgemein", Feldtyp Aktion: lesen */

$action = is_array($field['action'] ?? null) ? $field['action'] : [];

?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['buttonLabel']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml( !empty($action['buttonLabel']) ? $action['buttonLabel'] : $field['label'] ); ?></p>
                                                </div>
                                            </div>
                                        </div>
