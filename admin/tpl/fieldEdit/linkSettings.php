<?php /* Reiter "Einstellungen", Feldtyp Link: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_mode"><?php echo cbHtml($lang['label']['inputMask']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[mode]" id="_mode"<?php echo $modeSwitch; ?>>
<?php

$inputMask = cbSortAlphabet([
    'select' => $lang['field']['mode']['select'],
    'lookup' => $lang['field']['mode']['lookup'],
    'radio' => $lang['field']['mode']['radio'],
    'checkbox' => $lang['field']['mode']['checkbox']
]);

foreach( $inputMask as $key => $value ) {
    echo '                                            <option value="'. $key .'"'. ( $key == $field['mode'] ? ' selected' : '' ) .'>'. $value ."</option>\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _emptyOption<?php if( $field['mode'] != 'select' ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_emptyOption"><?php echo cbHtml($lang['label']['emptyOption']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_emptyOption">
                                                <input class="form-toggle" type="checkbox" name="field[emptyOption]" id="_emptyOption" value="1"<?php if( $field['emptyOption'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _selectAllOption<?php if( $field['mode'] != 'checkbox' ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_selectAllOption"><?php echo cbHtml($lang['label']['selectAllOption']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_selectAllOption">
                                                <input class="form-toggle" id="_selectAllOption" name="field[selectAllOption]" type="checkbox" value="1"<?php if( $field['selectAllOption'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _sortable<?php if( $field['mode'] != 'lookup' ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_sortable"><?php echo cbHtml($lang['label']['sortable']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_sortable">
                                                <input class="form-toggle" type="checkbox" name="field[sortable]" id="_sortable" value="1"<?php if( $field['sortable'] === TRUE ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_contentContainers"><?php echo cbHtml($lang['label']['contentContainers']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox _contentContainers">
                                            <label for="_contentContainers">
                                                <input class="form-checkbox" data-cb="checkAll" type="checkbox" name="checkbox[contentContainers][]" id="_contentContainers" value="all">
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['field']['all']); ?></span></span>
                                            </label>
                                            <div class="all"></div>
<?php

foreach( cbBuildFlatParentArray($choices->content) as $key => $value )
{
    echo '                                            <label';

    if( $value['depth'] > 0 ) {
        echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
    }

    echo ' for="_cb_'. $key .'">
                                                <input class="form-checkbox" type="checkbox" name="field[contentContainers][]" value="'. $key .'" id="_cb_'. $key .'"';

    if( isset($field['containers']) && in_array( $key, $field['containers'] ) )
    {
        // isset($value['checked']) && $value['checked'] === true ) {
        echo ' checked';
    }

    echo '>
                                                <span class="outer"><span class="form-check-label">'. cbHtml($value['title']) .'</span></span>
                                            </label>'."\n";

}

?>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_mediaContainers"><?php echo cbHtml($lang['label']['mediaContainers']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-checkbox _mediaContainers">
                                            <label for="_mediaContainers">
                                                <input class="form-checkbox" data-cb="checkAll" type="checkbox" name="checkbox[mediaContainers][]" id="_mediaContainers" value="all">
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['field']['all']); ?></span></span>
                                            </label>
                                            <div class="all"></div>
<?php

foreach( cbBuildFlatParentArray($choices->media) as $key => $value )
{
    echo '                                            <label';

    if( $value['depth'] > 0 ) {
        echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
    }

    echo ' for="_cb_'. $key .'">
                                                <input class="form-checkbox" type="checkbox" name="field[mediaContainers][]" value="'. $key .'" id="_cb_'. $key .'"';

    if( isset(($field['containers'])) && in_array( $key, $field['containers'] ) ) {
        echo ' checked';
    }

    echo '>
                                                <span class="outer"><span class="form-check-label">'. cbHtml($value['title']) .'</span></span>
                                            </label>'."\n";
}

?>
                                        </div>
                                    </div>
                                </div>
