<?php

/* Bearbeiten-Maske: Auswahl */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditSelect(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    $data = '';

    $options = cbContentEditSelectOptions($context, $field);

    // Ausgewählte Werte als Array
    $selected = [];
    if( isset($value['content']) && cbIsJsonArray($value['content']) ) {
        $selected = json_decode($value['content']);
    }

    // Nur Lesezugriff
    if( !is_null($field['readonly']) ) {
        $data .= cbContentEditSelectRead($field, $value, $options, $selected);
    }

    // Feld bearbeitbar
    else {
        $data .= cbContentEditSelectInput($context, $fieldId, $field, $value, $options, $selected);
    }

    return $data;
}



// Einträge der Auswahl: [Wert => Bezeichnung]
function cbContentEditSelectOptions(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field     # Einstellungen des Feldes
): array
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission, 'postId' => $postId, 'container' => $container, 'param' => $param] = $context;

    // Optionen auslesen
    $options  = [];

    // Workflow
    if( $field['fieldname'] == 'workflow' )
    {
        // Workflow der Rolle bzw. Standard-Workflow des Containers (siehe
        // cbWorkflowForContainer); Übergänge „mit Freigabe“ werden gekennzeichnet
        include_once C_BACKEND_PATH .'function/function.cbWorkflowForContainer.php';
        include_once C_BACKEND_PATH .'function/function.cbWorkflowStatusOptions.php';

        $currentStatus = null;

        if( $param['action'] == 'edit' )
        {
            try {
                $stmt = $pdo->prepare("SELECT `workflow` FROM `". C_TABLEPREFIX ."posts` WHERE `id` = :postId AND `clientId` = :clientId AND `deleted` IS NULL LIMIT 1");
                $stmt->execute([':postId' => $postId, ':clientId' => $permission['clientId']]);
                $currentStatus = $stmt->fetchColumn() ?: null;
            } catch (PDOException $e) {
                error_log('PDO error cbContentEdit #08: ' . $e->getMessage());
            }
        }

        $options = cbWorkflowStatusOptions(
            $lang,
            cbWorkflowForContainer($pdo, $permission, (int)$container['id']),
            $currentStatus
        );
    }

    // Template
    elseif( $field['fieldname'] == 'template' )
    {
        // Auswählbare Templates für den Container auslesen
        $sql = "SELECT `id`, `label` FROM `". C_TABLEPREFIX ."template` WHERE `clientId` = :clientId AND `type` = 'code' AND JSON_CONTAINS(`selectable`, :selectable) AND `deleted` IS NULL";
        // __pre($sql, 'select', '#16 - Auswählbare Templates für den Container auslesen');

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':clientId' => $permission['clientId'],
                ':selectable' => $container['id']
            ]);

            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Auswählbare Felder in Array umwandeln
            foreach( $result as $row ) {
                $options[$row['id']] = $row['label'];
            }
            // __pre($options, 'data', '#17 - Auswählbare Templates für den Container');
        } catch (PDOException $e) {
            error_log('PDO error cbContentEdit #09: ' . $e->getMessage());
        }
    }

    // Alles "normalen" Auswahlfelder
    else
    {
        // Auswählbare Felder in Array umwandeln
        foreach( explode("\n", $field['selectItems']) as $line )
        {
            list($key, $label) = explode("=", $line);
            $options[trim($key)] = trim($label);
        }
    }

    // LEER-Option hinzufügen
    if( !is_null($field['emptyOption']) ) {
        $options = ['0' => cbHtml($lang['content']['emptyOption'])] + $options;
    }

    return $options;
}



// Nur Lesezugriff
function cbContentEditSelectRead(
    array $field,     # Einstellungen des Feldes
    array $value,     # Inhalt und Meldungen des Feldes
    array $options,   # Einträge der Auswahl
    array $selected   # Ausgewählte Werte
): string
{
    $data = '';

    // Checkbox/Radio-Buttons
    if( in_array( $field['mode'], ['checkbox', 'radio'] ) )
    {
        $data .= '                                                <div class="card-content-checkbox">'."\n";

        foreach( $options as $key => $value )
        {
            $data .= '                                                    <span class="label">
                                                        <span class="'. $field['mode'] .'-read';

            if( in_array( $key, $selected ) ) {
                $data .= ' checked';
            }

            $data .= '"></span>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($value) .'</span></span>
                                                    </span>'."\n";
        }

        $data .= "                                                </div>\n";
    }

    // Auswahlfeld
    elseif( $field['mode'] == 'select' )
    {
        $data .= '                                                <div class="card-plaintext">'."\n";

        // Ersten Wert der ausgewählten Werte auslesen, welcher ein Key in den Optionen ist
        $firstValue = null;
        foreach( $selected as $key )
        {
            if( array_key_exists( $key, $options ) ) {
                $firstValue = $options[$key];
                break;
            }
        }

        if( !is_null($firstValue) ) {
            $data .= '                                                    <p>'. cbHtml($firstValue) ."</p>\n";
        }

        $data .= "                                                </div>\n";
    }

    return $data;
}



// Feld bearbeitbar
function cbContentEditSelectInput(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value,         # Inhalt und Meldungen des Feldes
    array $options,       # Einträge der Auswahl
    array $selected       # Ausgewählte Werte
): string
{
    ['lang' => $lang, 'path' => $path, 'hash' => $hash, 'inputName' => $inputName] = $context;
    $groupHash = substr(md5(serialize($path . $field['fieldname'])), 0, 8);
    $data = '';

    // Checkbox/Radio-Button
    if( in_array($field['mode'], ['checkbox', 'radio'] ) )
    {
        $data .= '                                                <div class="card-content-checkbox">'."\n";

        if( $field['mode'] == 'checkbox' && $field['selectAllOption'] == 1 )
        {
            $data .= '                                                    <label for="_'. cbHtml($field['fieldname']) .'All-'. $fieldId .'">
                                                        <input class="form-checkbox" data-attr="_'. $groupHash .'" id="_'. cbHtml($field['fieldname']) .'All-'. $fieldId .'" name="checkbox['. cbHtml($field['fieldname']) .']" type="checkbox" id="label-17"';

            // Checkbox als ausgewählt anzeigen, wenn alle Optionen ausgewählt sind
            if( isset($value['content']) && empty(array_diff(array_keys($options), json_decode($value['content'])) ) ) {
                $data .= ' checked';
            }

            $data .= '>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($lang['label']['selectAll']) .'</span></span>
                                                    </label>
                                                    <div class="all"></div>'."\n";
        }

        foreach( $options as $id => $name )
        {
            $data .= '                                                    <label for="_checkbox-'. cbHtml($fieldId) .'-'. cbHtml($id) .'">
                                                        <input class="form-checkbox" type="'. $field['mode'] .'" name="'. $inputName;

            if( $field['mode'] == 'checkbox' ) {
                $data .= '[]';
            }

            $data .= '" value="'. cbHtml($id) .'" id="_checkbox-'. cbHtml($fieldId) .'-'. cbHtml($id) .'"';

            if( in_array( $id, $selected ) ) {
                $data .= ' checked';
            }

            $data .= '>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($name) .'</span></span>
                                                    </label>'."\n";
        }

        $data .= "                                                </div>\n";
    }

    // Auswahl
    elseif( isset($options) && !empty($options) )
    {
        $data .= '                                                <select class="form-select form-select-fit" name="'. $inputName .'" id="_'. $hash .'">'."\n";

        foreach( $options as $id => $label )
        {
            $data .= '                                                    <option value="'. cbHtml($id).'"';

            if( in_array( $id, $selected ) ) {
                $data .= ' selected';
            }

            $data .= '>'. cbHtml($label)."</option>\n";
        }

        $data .= "                                                </select>\n";
    }

    return $data;
}

?>
