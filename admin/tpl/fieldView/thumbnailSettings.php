<?php /* Reiter "Einstellungen", Feldtyp Thumbnail: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['referenceField']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><a href="<?php echo $baseUrl .'?'. cbBuildQuery(['id' => $field['reference']]); ?>"><?php echo $choices->uploads[$field['reference']]; ?></a></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['thumbnailMode']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($lang['field']['mode'][$field['mode']]); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['width']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['width']) ) { echo $field['width'] .' '. cbHtml($lang['pixel']); } ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['height']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['height']) ) { echo $field['height'] .' '. cbHtml($lang['pixel']); } ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['keepRatio']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['keepRatio']) && $field['keepRatio'] === true ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['upscaleImage']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['upscale']) && $field['upscale'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['filetype']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($lang['field']['filetype'][$field['filetype']]); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['quality']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( !empty($field['quality']) ) { echo $field['quality'] .' '. cbHtml($lang['percent']); } ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['backgroundColor']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><span class="badge" style="background: <?php echo $field['background']; ?>; color: <?php echo cbContrastColor($field['background']); ?>"><?php echo cbHtml($field['background']); ?></span></p>
                                                </div>
                                            </div>
                                        </div>
<?php

// Prüfen, ob das Feld neu erzeugt werden soll
if( $rebuild ) { ?>

                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['rebuild']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p>
                                                        <a href="<?php echo C_BACKEND_URL; ?>rebuild/?<?php echo cbBuildQuery(['id' => $field['id']]); ?>" class="rebuildThumbnail"><?php echo cbHtml($lang['field']['rebuildThumbnail']); ?></a> <?php echo cbHtml($lang['field']['or']); ?>

                                                        <button type="button" data-submit="formRebuildCancel" class="rebuildThumbnailCancel"><?php echo cbHtml($lang['field']['rebuildThumbnailCancel']); ?></button>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                        <form action="<?php echo C_BACKEND_URL; ?>rebuild/?<?php echo cbBuildQuery(['action' => 'cancel', 'id' => $field['id']]); ?>" class="x" id="formRebuildCancel" method="post">
                                            <input type="hidden" name="id" value="<?php echo cbHtml($field['id']); ?>">
                                            <input type="hidden" name="hash" value="<?php echo $csrf->token('rebuildCancel', $field['id']); ?>">
                                            <input type="hidden" name="submitForm" value="1">
                                        </form>
<span<?php echo cbPart('openFrame', ['url' => C_BACKEND_URL .'rebuild/?'. cbBuildQuery(['id' => $field['id']])]); ?> hidden></span>
<?php } ?>
