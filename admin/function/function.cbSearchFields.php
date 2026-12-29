<?php

/* Suche: Liste aller durchsuchbaren Felder in einem Bereich */

// Rückgabe: [Feld => ['name' => Beschriftung, 'type' => Typ, ...]], alphabetisch nach Beschriftung. Auswahlfelder (select) haben 'options'.
// Unter 0 steht der leere erste Eintrag. Neuer Bereich: in cbSearchFieldsFunction() ergänzen.
function cbSearchFields(
    array $lang,        # Sprachdatei
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    string $area,       # Bereich
    mixed $containerId  # Container-ID, bei Beiträgen und Medien auch mehrere
): array
{
    $fields = [];
    $function = cbSearchFieldsFunction($area);

    if( $function )
    {
        include_once __DIR__ ."/function.$function.php";

        $fields = $function([
            'lang' => $lang,
            'pdo' => $pdo,
            'clientId' => $permission['clientId'],
            'area' => $area,
            'containerId' => $containerId
        ]);
    }

    uasort($fields, fn(array $a, array $b) => strnatcasecmp(cbSearchFieldsSortName($a['name']), cbSearchFieldsSortName($b['name'])));

    return [0 => ['name' => $lang['mdash'], 'type' => 'text']] + $fields;
}

// Welche Funktion liefert die Felder des Bereichs? Alle bekommen $context (siehe oben), null = Bereich ohne Suche
function cbSearchFieldsFunction(
    string $area
): ?string
{
    return match( $area ) {
        'content', 'media' => 'cbSearchFieldsPost',
        'rule', 'template' => 'cbSearchFieldsTemplate',
        'settingsSuperadmin', 'user' => 'cbSearchFieldsUser',
        'settingsContent', 'settingsGroup', 'settingsMedia', 'settingsRule', 'settingsTemplate' => 'cbSearchFieldsFolder',
        'settingsApi', 'settingsClient', 'settingsRole', 'settingsWorkflow' => 'cbSearchFieldsSettings',
        default => null
    };
}

// Umlaute und Akzente zum Sortieren ersetzen
function cbSearchFieldsSortName(
    ?string $name
): string
{
    $search   = ['Å', 'Ä',  'ä',  'Ö',  'ö',  'Ü',  'ü',  'ß',  '-', 'Ç', 'é', 'â', 'à', 'å', 'ç', 'ê', 'ë', 'è', 'ï', 'î', 'ì', 'Å', 'É', 'æ',  'Æ',  'ô', 'ò', 'û', 'ù', 'ÿ', 'á', 'í', 'ó', 'ú', 'ñ', 'Ñ', 'Á', 'Â', 'À', 'ã', 'Ã', 'Ð', 'Ê', 'Ë', 'È', 'Í', 'Î', 'Ï', 'Ì', 'Ó', 'Ô', 'Ò', 'õ', 'Õ', 'Ú', 'Û', 'Ù', 'ý', 'Ý'];
    $replace  = ['A', 'Ae', 'ae', 'Oe', 'oe', 'Ue', 'ue', 'ss', ' ', 'c', 'e', 'a', 'a', 'a', 'c', 'e', 'e', 'e', 'i', 'i', 'i', 'a', 'e', 'ae', 'ae', 'o', 'o', 'u', 'u', 'y', 'a', 'i', 'o', 'u', 'n', 'n', 'a', 'a', 'a', 'a', 'a', 'd', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'y', 'y'];

    return str_replace($search, $replace, (string)$name);
}



// Gemeinsames der Funktionen je Bereich -----------------------------------------------------------

// Wer hat den Eintrag wann angelegt und geändert? $by ergänzt Ersteller und Änderer, siehe cbSearchFieldsPersons()
function cbSearchFieldsHistory(
    array $lang,
    array $by = ['type' => 'integer']
): array
{
    return [
        'changed'   => ['name' => $lang['label']['changed2'], 'type' => 'datetime'],
        'changedBy' => ['name' => $lang['label']['changedBy']] + $by,
        'created'   => ['name' => $lang['label']['created2'], 'type' => 'datetime'],
        'createdBy' => ['name' => $lang['label']['createdBy']] + $by
    ];
}

// Personen für Ersteller und Änderer: bis 100 als Auswahl, darüber als Freitext nach dem Namen
function cbSearchFieldsPersons(
    array $context,
    array $types         # admin, user, superadmin
): array
{
    // Superadmins gehören zu keinem Mandanten, alle anderen müssen aus dem eigenen sein
    $where = "ugc.`deleted` IS NULL AND ugc.`type` IN(". implode(', ', array_fill(0, count($types), '?')) .") AND ( ugc.`clientId` = ? OR ugc.`type` = 'superadmin' )";
    $params = [...$types, $context['clientId']];

    $name = '';
    foreach( $context['lang']['nameFormat']['structure'] as $part ) {
        if( in_array( $part, ['firstname', 'lastname'], true ) ) {
            $name .= ", u.`$part`";
        }
    }

    // Eine Person mehr lesen, als die Auswahl zeigt
    $persons = cbSearchFieldsList(
        $context,
        "SELECT ugc.`id`, CONCAT_WS(?$name) AS `name` FROM `". C_TABLEPREFIX ."user_group_client` AS ugc LEFT JOIN `". C_TABLEPREFIX ."user` AS u ON u.`id` = ugc.`userId` WHERE $where ORDER BY ugc.`id` LIMIT 101",
        [$context['lang']['nameFormat']['divider'] ?? ' ', ...$params]
    );

    return count($persons) > 100 ? ['type' => 'lookup'] : ['type' => 'select', 'options' => $persons];
}

// Auswahl aus der Datenbank: [erste Spalte => zweite Spalte], leer bei einem Fehler
function cbSearchFieldsList(
    array $context,
    string $sql,
    array $params
): array
{
    try {
        $stmt = $context['pdo']->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch( PDOException $e ) {
        error_log('PDO error cbSearchFieldsList: '. $e->getMessage());
        return [];
    }
}

?>