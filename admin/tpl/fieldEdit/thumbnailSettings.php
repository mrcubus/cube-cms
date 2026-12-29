<?php /* Reiter "Einstellungen", Feldtyp Thumbnail: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['referenceField']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><a href="<?php echo C_BACKEND_URL .'fields/?'. cbBuildQuery(['id' => $field['targetField']]); ?>"><?php echo cbHtml($choices->uploads[$field['targetField']] ?? ''); ?></a></p>
                                        </div>
<?php } else { ?>
                                    <div class="card-label required"><label for="_reference"><?php echo cbHtml($lang['label']['referenceField']); ?></label></div>
                                    <div class="card-content">

                                        <select class="form-select form-select-fit" name="field[reference]" id="_reference">
<?php

// LEER-Option hinzufügen
$uploadFields = [0 => $lang['content']['emptyOption']] + $choices->uploads;

foreach( $uploadFields as $key => $value ) {
    echo '                                                    <option value="'. $key .'"'. ( isset($field['reference']) && $key == $field['reference'] ? ' selected' : '' ) .'>'. cbHtml($value) ."</option>\n";
}

unset($key);
unset($value);

unset($uploadFields);

?>
                                        </select>
<?php } ?>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['thumbnailMode']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['field']['mode'][$field['mode']]); ?></p>
                                        </div>

<?php } else { ?>
                                    <div class="card-label"><label for="_mode"><?php echo cbHtml($lang['label']['thumbnailMode']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[mode]" id="_mode">
                                            <option value="crop"<?php if( $field['mode'] == 'crop' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['mode']['crop']); ?></option>
                                            <option value="scale"<?php if( $field['mode'] == 'scale' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['mode']['scale']); ?></option>
                                            <option value="fill"<?php if( $field['mode'] == 'fill' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['mode']['fill']); ?></option>
                                        </select>
<?php } ?>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['width']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($field['width'] .' '. $lang['pixel']); ?></p>
                                        </div>
<?php } else { ?>
                                    <div class="card-label"><label for="_width"><?php echo cbHtml($lang['label']['width']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 150px" >
                                            <input class="form-input" type="text" name="field[width]" id="_width" value="<?php echo cbHtml($field['width']); ?>">
                                            <label for="_width" class="card-content-group-suffix"><?php echo cbHtml($lang['pixel']); ?></label>
                                        </div>
<?php } ?>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['height']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($field['height'] .' '. $lang['pixel']); ?></p>
                                        </div>
<?php } else { ?>
                                    <div class="card-label"><label for="_height"><?php echo cbHtml($lang['label']['height']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 150px" >
                                            <input class="form-input" type="text" name="field[height]" id="_height" value="<?php echo cbHtml($field['height']); ?>">
                                            <label for="_height" class="card-content-group-suffix"><?php echo cbHtml($lang['pixel']); ?></label>
                                        </div>
<?php } ?>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['keepRatio']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <div class="label">
                                                <span class="toggle-read<?php if( $field['keepRatio'] === TRUE ) { echo ' checked'; } ?>"></span>
                                            </div>
<?php } else { ?>
                                    <div class="card-label"><label for="_keepRatio"><?php echo cbHtml($lang['label']['keepRatio']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_keepRatio">
                                                <input class="form-toggle" type="checkbox" name="field[keepRatio]" id="_keepRatio" value="1"<?php if( $field['keepRatio'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['upscaleImage']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <div class="label">
                                                <span class="toggle-read<?php if( $field['upscale'] === TRUE ) { echo ' checked'; } ?>"></span>
                                            </div>
<?php } else { ?>
                                    <div class="card-label"><label for="_upscale"><?php echo cbHtml($lang['label']['upscaleImage']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_upscale">
                                                <input class="form-toggle" type="checkbox" name="field[upscale]" id="_upscale" value="1"<?php if( $field['upscale'] === true ) { echo ' checked'; } ?>>
                                            </label>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['filetype']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['field']['filetype'][$field['filetype']]); ?></p>
                                        </div>
<?php } else { ?>
                                    <div class="card-label"><label for="_filetype"><?php echo cbHtml($lang['label']['filetype']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[filetype]" id="_filetype">
                                            <option value="0"<?php if( $field['filetype'] == 0 ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['filetype'][0]); ?></option>
                                            <option value="jpg"<?php if( $field['filetype'] == 'jpg' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['filetype']['jpg']); ?></option>
                                            <option value="gif"<?php if( $field['filetype'] == 'gif' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['filetype']['gif']); ?></option>
                                            <option value="png"<?php if( $field['filetype'] == 'png' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['filetype']['png']); ?></option>
                                            <option value="webp"<?php if( $field['filetype'] == 'webp' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['filetype']['webp']); ?></option>
                                        </select>
<?php } ?>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['quality']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($field['quality'] .' '. $lang['percent']); ?></p>
<?php } else { ?>
                                    <div class="card-label"><label for="_quality"><?php echo cbHtml($lang['label']['quality']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 150px">
                                            <input class="form-input" type="text" name="field[quality]" id="_quality" value="<?php echo cbHtml($field['quality']); ?>">
                                            <label for="_quality" class="card-content-group-suffix"><?php echo cbHtml($lang['percent']); ?></label>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
<?php if( $field['fieldname'] == 'preview' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['backgroundColor']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><span class="badge" style="background: <?php echo $field['background']; ?>; color: <?php echo cbContrastColor($field['background']); ?>"><?php echo $field['background'] ?></span></p>
<?php } else { ?>
                                    <div class="card-label"><label for="_background"><?php echo cbHtml($lang['label']['backgroundColor']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 250px">
                                            <input class="form-input" type="text" name="field[background]" id="_background" value="<?php echo cbHtml($field['background']); ?>">
                                            <label for="_background" class="card-content-group-suffix"><?php echo cbHtml($lang['label']['hexCode']); ?></label>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_rebuild"><?php echo cbHtml($lang['label']['rebuild']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_rebuild">
                                                <input class="form-toggle" type="checkbox" name="field[rebuild]" id="_rebuild" value="1"<?php if( $field['rebuild'] === true ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
