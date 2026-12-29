<?php

include_once(__DIR__ .'/function.cbRuleApplies.php');

/* Regeln eines Containers auf die Eingaben anwenden */

// Ändert die Werte in $postArray. Ausgeblendete und nur lesbare Felder mit einer Regel werden dabei zu Feldern, die
// geprüft und gespeichert werden: Sie kommen in $fields und $fieldIds dazu.
//
// Rückgabe: [
//   'fields'  => [Feld-ID => true], auf diese Felder wurde eine Regel angewendet,
//   'targets' => [Feld-ID => IDs], Verknüpfungen, die eine Regel hinzugefügt hat: Sie gelten auch ohne Leserecht des
//                Benutzers (cbValidateFieldLinks)
// ]
function cbValidatePostRules(
    PDO $pdo,             # DB-Verbindung
    array $permission,    # Zugriffsrechte
    array $container,     # Einstellungen des Containers
    mixed $postId,        # Post-ID
    array &$postArray,    # POST-Array
    array $allFields,     # Alle Felder des Containers
    array &$fields,       # Bearbeitbare Felder
    array &$fieldIds,     # Felder der Struktur, die geprüft werden
    array $fieldIdsAll,   # Felder der Struktur, auch die ausgeblendeten
    array $keptPasswords  # Felder mit unverändertem Passwort
): array
{
    $result = ['fields' => [], 'targets' => []];
    $visible = $fieldIds;

    foreach( cbValidatePostRulesRead($pdo, $permission, $container) as $rule )
    {
        $fieldId = $rule['fieldId'];

        // Modus (immer/API/Backend) und "Anwenden auf" (egal/eingeblendet/ausgeblendet) prüfen
        if( !cbRuleApplies($rule, in_array($fieldId, $visible)) ) {
            continue;
        }

        // Ein unverändertes Passwort hat die Regel schon beim Speichern durchlaufen
        if( in_array($fieldId, $keptPasswords) ) {
            continue;
        }

        $function = $rule['function'];

        if( !cbValidatePostRulesLoad($permission, $function) ) {
            continue;
        }

        $before = $postArray[$postId][$fieldId] ?? null;

        // Eingeblendetes Feld mit Wert: Die Regel bekommt ihn. Alle anderen Felder der Struktur beginnen leer, was für
        // sie geschickt wurde, zählt nicht.
        if( !is_null($before) && in_array($fieldId, $fieldIds) ) {
            $postArray[$postId][$fieldId] = $function($pdo, $before, $container, $postArray);
        }
        elseif( in_array($fieldId, $fieldIdsAll) )
        {
            $postArray[$postId][$fieldId] = $function($pdo, null, $container, $postArray);

            if( !in_array($fieldId, $fieldIds) ) {
                $fieldIds[] = $fieldId;
            }

            $fields[$fieldId] ??= ['readonly' => null] + $allFields[$fieldId];
        }
        else {
            continue;
        }

        $result['fields'][$fieldId] = true;
        $field = $fields[$fieldId] ?? null;

        if( $field && in_array($field['type'], ['link', 'relation']) && $field['mode'] != 'embed' ) {
            $added = array_diff(cbValidatePostRulesLinkIds($postArray[$postId][$fieldId]), cbValidatePostRulesLinkIds($before));
            $result['targets'][$fieldId] = array_merge($result['targets'][$fieldId] ?? [], $added);
        }
    }

    return $result;
}



// Aktive Regeln eines Containers in ihrer Reihenfolge
function cbValidatePostRulesRead(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    array $container    # Einstellungen des Containers
): array
{
    try {
        $sql = "SELECT ccr.`fieldId`, r.`function`, ccr.`mode`, ccr.`apply` FROM `" . C_TABLEPREFIX . "content_container_rules` AS ccr LEFT JOIN `" . C_TABLEPREFIX . "rule` AS r ON r.`id` = ccr.`ruleId` WHERE ccr.`clientId` = :clientId AND ccr.`containerId` = :containerId AND ccr.`status` = 'active' AND r.`deleted` IS NULL AND r.`status` = 'active' ORDER BY ccr.`order` + 0, ccr.`id`";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':clientId' => $permission['clientId'],
            ':containerId' => $container['id']
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log('PDO error: ' . $e->getMessage());
        return [];
    }
}



// Datei einer Regel einbinden. Rückgabe: Lässt sich die Funktion aufrufen?
function cbValidatePostRulesLoad(
    array $permission,  # Zugriffsrechte
    string $function    # Name der Funktion
): bool
{
    $path = C_RULE_PATH . $permission['clientId'] .'/'. $function .'.cube';

    // Regeln dürfen nicht wie Funktionen des CMS heißen
    if( in_array($function, ['cbData', 'cbTemplate']) || !file_exists($path) ) {
        return false;
    }

    include_once $path;
    return function_exists($function);
}



// IDs der Verknüpfungen aus einem Array oder einem Text mit Kommas
function cbValidatePostRulesLinkIds( mixed $value ): array
{
    return array_map('strval', array_filter(is_array($value) ? $value : explode(',', (string)$value), 'is_scalar'));
}

?>
