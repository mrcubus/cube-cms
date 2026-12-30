<?php

/* Reiter "Antwort", Feldtyp Aktion: bearbeiten */

$action = is_array($field['action'] ?? null) ? $field['action'] : [];

// Eine Zuordnung ausgeben ($index = '__i__' für die Vorlage neuer Zeilen)
$renderMapping = function( string|int $index, array $mapping ) use ( $choices, $lang ): string
{
    $name = 'field[action][mappings]['. $index .']';
    $id = '_mapping-'. $index;

    $fieldId = (int) ( $mapping['fieldId'] ?? 0 );
    $condition = $mapping['condition'] ?? 'always';
    $position = $mapping['position'] ?? 'replace';
    $targetType = $choices->action[$fieldId]['type'] ?? '';

    // Aufbau wie ein Absatz: Steuerleiste (Löschen) und Inhalt
    $html = '                                <div class="card-action-mapping" data-index="'. cbHtml($index) .'">
                                    <div class="card-embed-controls">
                                        <span class="space"></span>
                                        <button type="button" class="delete _mappingRemove" title="'. cbHtml($lang['fieldAction']['mappingRemove']) .'" aria-label="'. cbHtml($lang['fieldAction']['mappingRemove']) .'">'. cbRenderSvg(C_BACKEND_PATH . 'img/icon/trash.svg') .'</button>
                                    </div>
                                    <div class="card-action-mapping-body">
                                    <div class="card-field card-field-inline _mappingKey">
                                        <div class="card-label"><label for="'. $id .'-key">'. cbHtml($lang['fieldAction']['key']) .'</label><p>'. cbHtml($lang['fieldAction']['keyNote']) .'</p></div>
                                        <div class="card-content">
                                            <input class="form-input" type="text" name="'. $name .'[key]" id="'. $id .'-key" value="'. cbHtml($mapping['key'] ?? '') .'">
                                        </div>
                                    </div>
                                    <div class="card-field card-field-inline">
                                        <div class="card-label required"><label for="'. $id .'-fieldId">'. cbHtml($lang['fieldAction']['targetField']) .'</label></div>
                                        <div class="card-content">
                                            <select class="form-select form-select-fit _mappingField" name="'. $name .'[fieldId]" id="'. $id .'-fieldId">
                                                <option value="" data-type="">'. cbHtml($lang['content']['emptyOption']) ."</option>\n";

    foreach( $choices->action as $actionFieldId => $actionField ) {
        $html .= '                                                <option value="'. $actionFieldId .'" data-type="'. cbHtml($actionField['type']) .'"'. ( $actionFieldId === $fieldId ? ' selected' : '' ) .'>'. cbHtml($actionField['label']) .' ('. cbHtml($lang['field']['type'][$actionField['type']]) .")</option>\n";
    }

    $html .= '                                            </select>
                                        </div>
                                    </div>
                                    <div class="card-field card-field-inline">
                                        <div class="card-label"><label for="'. $id .'-condition">'. cbHtml($lang['fieldAction']['condition']) .'</label></div>
                                        <div class="card-content">
                                            <select class="form-select form-select-fit _mappingCondition" name="'. $name .'[condition]" id="'. $id .'-condition">'."\n";

    foreach( ['always' => 'conditionAlways', 'empty' => 'conditionEmpty', 'filled' => 'conditionFilled', 'equals' => 'conditionEquals', 'notEquals' => 'conditionNotEquals'] as $key => $label ) {
        $html .= '                                                <option value="'. $key .'"'. ( $key === $condition ? ' selected' : '' ) .'>'. cbHtml($lang['fieldAction'][$label]) ."</option>\n";
    }

    $html .= '                                            </select>
                                        </div>
                                    </div>
                                    <div class="card-field card-field-inline _mappingValues'. ( in_array( $condition, ['equals', 'notEquals'], true ) ? '' : ' x' ) .'">
                                        <div class="card-label"><label for="'. $id .'-values">'. cbHtml($lang['fieldAction']['values']) .'</label><p>'. cbHtml($lang['fieldAction']['valuesNote']) .'</p></div>
                                        <div class="card-content">
                                            <textarea class="form-textarea" name="'. $name .'[values]" id="'. $id .'-values" rows="3">'. cbHtml( implode("\n", $mapping['values'] ?? []) ) .'</textarea>
                                        </div>
                                    </div>
                                    <div class="card-field card-field-inline _mappingPosition'. ( $targetType == 'text' ? '' : ' x' ) .'">
                                        <div class="card-label"><label for="'. $id .'-position">'. cbHtml($lang['fieldAction']['position']) .'</label></div>
                                        <div class="card-content">
                                            <select class="form-select form-select-fit _mappingPositionSelect" name="'. $name .'[position]" id="'. $id .'-position">'."\n";

    foreach( ['replace' => 'positionReplace', 'before' => 'positionBefore', 'after' => 'positionAfter'] as $key => $label ) {
        $html .= '                                                <option value="'. $key .'"'. ( $key === $position ? ' selected' : '' ) .'>'. cbHtml($lang['fieldAction'][$label]) ."</option>\n";
    }

    $html .= '                                            </select>
                                        </div>
                                    </div>
                                    <div class="card-field card-field-inline _mappingSeparator'. ( $targetType == 'text' && $position != 'replace' ? '' : ' x' ) .'">
                                        <div class="card-label"><label for="'. $id .'-separator">'. cbHtml($lang['fieldAction']['separator']) .'</label></div>
                                        <div class="card-content">
                                            <input class="form-input" type="text" name="'. $name .'[separator]" id="'. $id .'-separator" value="'. cbHtml( str_replace(["\n", "\t"], ['\n', '\t'], $mapping['separator'] ?? ' ') ) .'" style="width: 120px">
                                        </div>
                                    </div>
                                    </div>
                                </div>'."\n";

    return $html;
};

?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_actionResponse"><?php echo cbHtml($lang['fieldAction']['response']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" name="field[action][response]" id="_actionResponse">
                                            <option value="single"<?php if( ( $action['response'] ?? 'single' ) == 'single' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['fieldAction']['responseSingle']); ?></option>
                                            <option value="multiple"<?php if( ( $action['response'] ?? '' ) == 'multiple' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['fieldAction']['responseMultiple']); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['fieldAction']['mappings']); ?></span><p><?php echo cbHtml($lang['fieldAction']['positionNote']); ?></p></div>
                                    <div class="card-content">
                                        <div class="_mappings">
<?php

$mappings = !empty($action['mappings']) ? $action['mappings'] : [['condition' => 'always', 'position' => 'replace', 'separator' => ' ']];

foreach( array_values($mappings) as $index => $mapping ) {
    echo $renderMapping( $index, $mapping );
}

?>
                                        </div>
                                        <template id="_mappingTemplate"><?php echo $renderMapping( '__i__', ['condition' => 'always', 'position' => 'replace', 'separator' => ' '] ); ?></template>
                                        <button type="button" class="btn btn-icon btn-blue _mappingAdd"><?php echo cbRenderSvg(C_BACKEND_PATH . 'img/icon/plus.svg'); ?><?php echo cbHtml($lang['fieldAction']['mappingAdd']); ?></button>
                                    </div>
                                </div>
