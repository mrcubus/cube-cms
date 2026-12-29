<?php /* Reiter "Einstellungen", Feldtyp Relation: bearbeiten */ ?>
                                <div class="card-field card-field-inline">
<?php if( $param['action'] == 'edit' ) { ?>
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['targetContainer']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php

if( array_key_exists( $field['containers'][0], $choices->all ) ) {
    echo '<a href="'. C_BACKEND_URL . $targetContainerZone .'/?'. cbBuildQuery(['container' => $field['containers'][0]]) .'">'. cbHtml($choices->all[$field['containers'][0]]['title'] ?? '') .'</a>';
} else {
    echo cbHtml($choices->all[$field['containers'][0]]['title'] ?? '');
}

if( $container->id == $field['containers'][0] ) {
    echo ' '. $lang['field']['selfRelation'];
}

?></p>
                                        </div>
                                    </div>
<?php } else { ?>
                                    <div class="card-label"><label for="_container"><?php echo cbHtml($lang['label']['targetContainer']); ?></label></div>
                                    <div class="card-content">
                                        <div class="value fake-cell">
                                            <select class="form-select form-select-fit" name="field[containers]" id="_container"<?php echo cbPart('subfields'); ?>>
<?php

foreach( $choices->all as $key => $value )
{
    echo '                                                <option value="'. $key .'"'. ( isset($field['containers']) && $key == $field['containers'] ? ' selected' : '' ) .'>';

    for( $i=0; $i < $value['depth']; $i++) {
        echo " &nbsp; &nbsp;";
    }

    if( $value['depth'] > 0 ) {
        echo ' &rdca; ';
    }

    echo cbHtml($value['title']) .'</option>'."\n";
}

?>
                                            </select>
                                        </div>
                                        <div class="suffix append fake-cell _showOnSelfRelation<?php if( ( !empty($field['containers']) || key($choices->all) != $container->id ) && ( empty($field['containers']) || $field['containers'] != $container->id ) ) { echo ' x'; } ?>"><?php echo cbHtml($lang['field']['selfRelation']); ?></div>
                                    </div>
<?php } ?>
                                </div>
<?php if( $param['action'] == 'new' ) { ?>
                                <div class="card-field card-field-inline _hideOnSelfRelation<?php if( $field['containers'] == $container->id ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_targetFieldname"><?php echo cbHtml($lang['label']['targetFieldname']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[targetFieldname]" id="_targetFieldname" value="<?php echo cbHtml($field['targetFieldname']); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_targetLabel"><?php echo cbHtml($lang['label']['targetLabel']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="field[targetLabel]" id="_targetLabel" value="<?php echo cbHtml($field['targetLabel']); ?>">
                                    </div>
                                </div>
<?php } elseif( $container->id != $field['containers'][0] ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['targetFieldname']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($field['targetFieldname']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['targetLabel']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($field['targetLabel']); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_mode"><?php echo cbHtml($lang['label']['inputMask']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[mode]" id="_mode"<?php echo $modeSwitch; ?>>
<?php

// Anderer Container: beim Bearbeiten steht er fest, bei neuen Feldern ist es die Auswahl
$targetId = is_array($field['containers']) ? $field['containers'][0] : $field['containers'];

// Unterschiedliche Optionen je nach Relations-Art
$inputMask = [
    'select' => $lang['field']['mode']['select'],
    'lookup' => $lang['field']['mode']['lookup'],
    'radio' => $lang['field']['mode']['radio'],
    'checkbox' => $lang['field']['mode']['checkbox']
];

// Option "Absatz" ist nur verfügbar, wenn die Eingabemaske des Ziel-Containers nicht "embed" ist
// oder bei neuen Feldern. Bei neuen Feldern gibt es noch keine Back-Relation und somit kann sofort
// ein Embed erzeugt werden.
if(
    $param['action'] == 'new' ||
    (
        $container->id != $field['containers'][0] &&
        isset($field['targetMode']) &&
        $field['targetMode'] != 'embed'
    )
) {
    $inputMask += ['embed' => $lang['field']['mode']['embed']];
}

foreach( cbSortAlphabet($inputMask) as $key => $value )
{
    echo '                                                    <option value="'. $key .'"'. ( $key == $field['mode'] ? ' selected' : '' );

    if( $container->id == $targetId && $key == 'embed' ) {
        echo ' class="x"';
    }

    echo '>'. $value ."</option>\n";
}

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
                                <div class="card-field card-field-inline _subfield<?php if( $field['mode'] == 'embed' ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_subfield"><?php echo cbHtml($lang['label']['subfield']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[subfield]" id="_subfield">
<?php

include C_BACKEND_PATH .'tpl/fieldSubfields.php';

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _selectAllOption<?php if( $field['mode'] != 'checkbox' ) { echo ' x'; } ?>">
                                    <div class="card-label"><label for="_selectAllOption"><?php echo cbHtml($lang['label']['selectAllOption']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_selectAllOption">
                                                <input class="form-toggle" type="checkbox" name="field[selectAllOption]" id="_selectAllOption" value="1"<?php if( $field['selectAllOption'] === true ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _sortable<?php if( !in_array($field['mode'], ['embed', 'lookup'] ) ) { echo ' x'; }?>">
                                    <div class="card-label"><label for="_sortable"><?php echo cbHtml($lang['label']['sortable']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_sortable">
                                                <input class="form-toggle" type="checkbox" name="field[sortable]" id="_sortable" value="1"<?php if( $field['sortable'] === true ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline _inherit<?php if( $field['mode'] != 'embed' ) { echo ' x'; }?>">
                                    <div class="card-label"><label for="_inherit"><?php echo cbHtml($lang['label']['inherit']); ?></label></div>
                                    <div class="card-content">
                                        <div class="card-content-toggle">
                                            <label for="_inherit">
                                                <input class="form-toggle" type="checkbox" name="field[inherit]" id="_inherit" value="1"<?php if( $field['inherit'] === true ) { echo ' checked'; } ?>>
                                            </label>
                                        </div>
                                    </div>
                                </div>
