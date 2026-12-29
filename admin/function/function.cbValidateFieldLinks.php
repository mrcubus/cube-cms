<?php

/* Inhalt vor dem Speichern validieren: Link und Relation (außer Absätze) */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
//
// Neu verknüpfen lässt sich nur, was der Benutzer sehen darf: Container mit Leserecht, keine privaten Beiträge anderer.
// Alles andere fällt weg wie ein Beitrag, den es nicht gibt. Ohne diese Prüfung bleiben:
// - Verknüpfungen, die der Beitrag schon hat (sonst gingen sie verloren, wenn jemand anderes speichert)
// - Verknüpfungen, die eine Regel gesetzt hat ($field['ruleTargets'], siehe cbValidatePost())
// Bei Arbeitskopien zählt, was die Person sehen darf, die sie angelegt hat ($permission['linkPermission'],
// siehe cbPostCheckoutValidate()).
function cbValidateFieldLinks(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    mixed $value     # Wert(e)
): array
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission, 'postId' => $postId] = $context;
    $data = [];

    // Wer muss die Ziele sehen dürfen? Und welche Ziele sind schon verknüpft?
    $access = new Cube\Access\Access($permission['linkPermission'] ?? $permission);
    $linked = [];

    // Wert des Feldes
    $data['content'] = null;

    if( isset($value) && is_array($value) && !empty($value) ) {
        $data['content'] = $value;
    } elseif( isset($value) && is_string($value) && $value != '' ) {
        $data['content'] = explode(',', $value);
    }

    if( !is_null($data['content']) )
    {
        $postIds = $data['content'];

        // JSON dekodieren
        $containers = json_decode($field['containers'], true);

        // Platzhalter für die IN-Klausel erstellen
        $placeholdersId = implode(', ', array_fill(0, count($postIds), '?'));
        $placeholdersContainerId = implode(', ', array_fill(0, count($containers), '?'));

        $ruleTargets = array_map('strval', $field['ruleTargets'] ?? []);

        // Prüfen, ob die Posts, auf die verlinkt werden soll, zu den Container-IDs passen
        $sql = "SELECT p.`id`, p.`title`, p.`containerId`, ( ( p.`workflow` IS NOT NULL AND p.`workflow` != 'private' ) OR p.`createdBy` <=> ? ) AS `visible`, EXISTS( SELECT 1 FROM `". C_TABLEPREFIX ."relation` AS r WHERE r.`postId` = ? AND r.`fieldId` = ? AND r.`targetId` = p.`id` ) AS `linked` FROM `". C_TABLEPREFIX ."posts` AS p WHERE p.`id` IN(". $placeholdersId .") AND p.`containerId` IN(". $placeholdersContainerId .") AND p.`clientId` = ? AND p.`deleted` IS NULL ORDER BY FIELD(p.`id`, ". $placeholdersId .")";
        // __pre($sql, 'select', '#05 - Prüfen, ob die Posts, auf die verlinkt werden soll, zu den Container-IDs passen');

        $data['content'] = [];

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_merge([$access->ugcId(), is_numeric($postId) ? (int)$postId : 0, $field['id']], $postIds, $containers, [$permission['clientId']], $postIds));

            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Ergebnis abrufen
            foreach( $result as $row )
            {
                if( $row['linked'] ) {
                    $linked[] = $row['id'];
                }
                elseif( !in_array((string)$row['id'], $ruleTargets, true) && !( $row['visible'] && $access->containerView($row['containerId']) ) ) {
                    continue;
                }

                $data['content'][$row['id']] = [
                    'containerId' => $row['containerId'],
                    'title' => $row['title']
                ];
            }

        } catch (PDOException $e) {
            error_log('PDO error: ' . $e->getMessage());
        }

        // Sortierung
        $orderedContent = [];
        foreach( $data['content'] as $id => $item )
        {
            // Überprüfen, ob der Schlüssel noch existiert
            if( array_key_exists($id, $data['content']) ) {
                $orderedContent[$id] = $item;
            }
        }

        $data['content'] = $orderedContent;
    }

    // Feld darf nicht leer sein. Ein leeres Array heißt: Keinen der übergebenen Posts gibt es (mehr)
    if( $field['notEmpty'] == 1 && empty($data['content']) )
    {
        $data['error'] = true;
        $data['errorCode'] = 23;
        $data['errorMsg'] = sprintf( $lang['content']['error'][7], $field['label'] );
    }

    // Wert vorhanden
    else
    {
        // Bei Eingabemaske Select und Radio-Button darf rein technisch max. 1 Post vorhanden sein
        if( in_array( $field['mode'], ['radio', 'select'] ) && !is_null($data['content']) && count($data['content']) > 1 )
        {
            $data['error'] = true;
            $data['errorCode'] = 24;
            $data['errorMsg'] = sprintf( $lang['content']['error'][37], $field['label'], 1 );
        }
        else
        {
            // Das "parent" Feld wird anders behandelt als andere Felder, weil man Einträge
            // nicht unter sich oder Kinder verschieben kann
            if( $field['fieldname'] == 'parent' )
            {
                // JSON dekodieren
                $containers = json_decode($field['containers'], true);

                // Platzhalter für die IN-Klausel erstellen
                $placeholders = implode(',', array_fill(0, count($containers), '?'));

                $params = $containers;
                $params[] = $access->ugcId();

                // Der bisherige übergeordnete Beitrag bleibt erlaubt, auch wenn er privat ist und jemand anderem gehört
                $linkedSql = $linked ? ' OR `id` IN('. implode(', ', array_fill(0, count($linked), '?')) .')' : '';
                array_push($params, ...$linked);

                // Alle aktiven und inaktiven Posts, Entwürfe sowie private selbst erstellte Posts auslesen
                $sql = "SELECT `id`, `parentId`, `title` FROM `". C_TABLEPREFIX ."posts` WHERE `containerId` IN(". $placeholders .") AND `deleted` IS NULL AND ( ( `workflow` != 'private' AND `workflow` IS NOT NULL ) OR `createdBy` = ?". $linkedSql ." )";
                // __pre($sql, 'select', '#05 - Alle aktiven und inaktiven Posts, Entwürfe sowie private selbst erstellte Posts auslesen');

                $posts = [];

                try {
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);

                    $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Ergebnis abrufen
                    foreach( $result as $row )
                    {
                        $posts[$row['id']] = [
                            'id' => $row['id'],
                            'title' => $row['title'],
                            'parentId' => $row['parentId']
                        ];
                    }

                } catch (PDOException $e) {
                    error_log('PDO error: ' . $e->getMessage());
                }

                if( !empty($posts) )
                {
                    // Verschachtelten Array aller Beiträge erstellen und um
                    // Verschachtelungstiefe ergänzen. Eigenen Post plus Kinder entfernen.
                    $posts = cbBuildNestedParentArray($posts, $lang, $postId);
                    // __pre($posts, 'data', '#06 - Verschachtelten Array aller Beiträge erstellen und um Verschachtelungstiefe ergänzen. Eigenen Post plus Kinder entfernen.');

                    // Verschachtelten Array in flachen Array umwandeln
                    $posts = cbBuildFlatParentArray($posts);
                    // __pre($posts, 'data', '#07 - Verschachtelten Array in flachen Array umwandeln');

                    if( !empty($value) && ( !array_key_exists($value, $posts) || !array_key_exists($value, $data['content'] ?? []) ) )
                    {
                        $data['error'] = true;
                        $data['errorCode'] = 60;
                        $data['errorMsg'] = $lang['content']['error'][44];
                    }
                }
            }
            else
            {
                // Mindestwert nicht erreicht
                if( !is_null($field['itemsMin']) && ( is_null($data['content']) || count($data['content']) < $field['itemsMin'] ) )
                {
                    $data['error'] = true;
                    $data['errorCode'] = 25;
                    $data['errorMsg'] = sprintf( ( ( $field['itemsMin'] == 1 ) ? $lang['content']['error'][35] : $lang['content']['error'][36] ), $field['label'], $field['itemsMin'] );
                }

                // Maximalwert überschritten
                elseif( !is_null($field['itemsMax']) && !is_null($data['content']) && count($data['content']) > $field['itemsMax'] )
                {
                    $data['error'] = true;
                    $data['errorCode'] = 26;
                    $data['errorMsg'] = sprintf( ( ( $field['itemsMax'] == 1 ) ? $lang['content']['error'][37] : $lang['content']['error'][38] ), $field['label'], $field['itemsMax'] );
                }
            }
        }
    }

    return $data;
}

?>
