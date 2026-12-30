<?php

/* Eine Zeile in der Maske für die Regeln eines Containers, auch einzeln zum Hinzufügen */

$name = 'rules['. $key .']';

$renderSelect = function(string $field, array $options, mixed $selected, string $class, string $caption) use ( $name ): void
{
    echo '                                        <select class="'. $class .'" name="'. $name .'['. $field .']" aria-label="'. cbHtml($caption) .'">'."\n";

    foreach( $options as $value => $label ) {
        echo '                                            <option value="'. $value .'"'. ( (string)$value === (string)$selected ? ' selected' : '' ) .'>'. cbHtml($label) ."</option>\n";
    }

    echo "                                        </select>\n";
};

?>
                                <tr>
                                    <td class="start"><label for="label-<?php echo $key; ?>"><input class="form-toggle" aria-label="<?php echo cbHtml($lang['table']['status']); ?>" id="label-<?php echo $key; ?>" name="<?php echo $name; ?>[status]" type="checkbox" value="1"<?php if( $row['status'] === 'active' ) { echo ' checked'; } ?>></label></td>
                                    <td class="text">
<?php $renderSelect('field', $options['fields'], $row['fieldId'], 'form-select _form-select-fit', $lang['table']['field']); ?>
                                    </td>
                                    <td class="text">
<?php $renderSelect('rule', $options['rules'], $row['ruleId'], 'form-select _form-select-fit', $lang['table']['rule']); ?>
                                    </td>
                                    <td class="text">
<?php $renderSelect('apply', $options['apply'], $row['apply'], 'form-select form-select-fit', $lang['table']['ruleUseOn']); ?>
                                    </td>
                                    <td class="text">
<?php $renderSelect('mode', $options['modes'], $row['mode'], 'form-select form-select-fit', $lang['table']['mode']); ?>
                                    </td>
                                    <td>
                                        <button type="button" class="rulesDelete icon" title="<?php echo cbHtml($lang['search']['remove']); ?>"><?php echo cbRenderSvg(C_BACKEND_PATH .'img/icon/trash.svg'); ?></button>
                                    </td>
                                </tr>
