<?php /* Reiter "Karte", Feldtyp Koordinaten: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_showMap"><?php echo cbHtml($lang['label']['showMap']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_showMap">
                                                <input class="form-toggle" id="_showMap" name="field[showMap]" type="checkbox" value="1"<?php if( $field['showMap'] === true ) { echo ' checked'; } ?><?php echo cbPart('showWhen', ['._showMap' => ['1']]); ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _showMap<?php if( !isset($field['showMap']) || $field['showMap'] !== true ) { echo ' x'; } ?>">
                                    <div class="card-label required"><label for="_width"><?php echo cbHtml($lang['label']['width']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row">
                                            <div class="col" style="width: 100px">
                                                <input class="form-input" type="text" name="field[width]" id="_width" value="<?php echo cbHtml($field['width']); ?>">
                                            </div>
                                            <div class="col">
                                                <select class="form-select form-select-fit" name="field[widthUnit]" id="_widthUnit" aria-label="<?php echo cbHtml($lang['label']['width'] .': '. $lang['aria']['unit']); ?>">
                                                    <option value="percent"<?php if( $field['widthUnit'] == 'percent' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['percent']); ?></option>
                                                    <option value="px"<?php if( $field['widthUnit'] == 'px' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['pixel']); ?></option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _showMap<?php if( !isset($field['showMap']) || $field['showMap'] !== true ) { echo ' x'; } ?>">
                                    <div class="card-label required"><label for="_height"><?php echo cbHtml($lang['label']['height']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-group" style="width: 175px">
                                            <input class="form-input" type="text" name="field[height]" id="_height" value="<?php echo cbHtml($field['height']); ?>">
                                            <label for="_height" class="card-content-group-suffix"><?php echo cbHtml($lang['pixel']); ?></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _showMap<?php if( !isset($field['showMap']) || $field['showMap'] !== true ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_mapType"><?php echo cbHtml($lang['label']['mapType']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[mapType]" id="_mapType">
                                            <option value="map"<?php if( $field['mapType'] == 'map' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['map']); ?></option>
                                            <option value="satellite"<?php if( $field['mapType'] == 'satellite' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['field']['satellite']); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _showMap<?php if( !isset($field['showMap']) || $field['showMap'] !== true ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_zoom"><?php echo cbHtml($lang['label']['zoomLevel']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[zoom]" id="_zoom">
<?php

$zoomLevel = [0 => $lang['field']['zoomSmall'], 1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5, 6 => 6, 7 => 7, 8 => 8, 9 => 9, 10 => 10, 11 => 11, 12 => 12, 13 => 13, 14 => 14, 15 => 15, 16 => 16, 17 => 17, 18 => 18, 19 => 19, 20 => 20, 21 => 21, 22 => $lang['field']['zoomLarge']];

foreach( $zoomLevel as $key => $value ) {
    echo '                                            <option value="'. $key .'"'. ( $key == $field['zoom'] ? ' selected' : '' ) .'>'. $value ."</option>\n";
}

?>
                                        </select>
                                    </div>
                                </div>
