<?php

/* Eingebettete Templates im Code finden */

// Gesucht wird 'template' => 'name', 'query' => 'name' und 'nothingFound' => 'name', mit beliebigen Leerzeichen und
// Anführungszeichen. Namen aus Variablen oder zusammengesetzten Texten lassen sich nicht auflösen.
//
// Rückgabe: [Position des Schlüssels => ['id' => ID des Templates, 'end' => Position des Namens]]
function cbTokenizerLinks(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    array $tokens       # Bestandteile des Codes aus token_get_all()
): array
{
    $links = [];
    $ids = [];  # Bereits gesuchte Templates, null = nicht gefunden

    foreach( $tokens as $index => $token )
    {
        $key = cbTokenizerText($token);

        if( !in_array($key, ['template', 'query', 'nothingFound'], true) ) {
            continue;
        }

        $arrow = cbTokenizerNext($tokens, $index);
        $end = cbTokenizerNext($tokens, $arrow);
        $filename = cbTokenizerText($tokens[$end] ?? null);

        if( ( $tokens[$arrow][0] ?? null ) !== T_DOUBLE_ARROW || is_null($filename) ) {
            continue;
        }

        $type = $key === 'query' ? 'query' : 'code';

        if( !array_key_exists("$type $filename", $ids) ) {
            $ids["$type $filename"] = cbTokenizerTemplateId($pdo, $permission, $type, $filename);
        }

        if( $ids["$type $filename"] ) {
            $links[$index] = ['id' => $ids["$type $filename"], 'end' => $end];
        }
    }

    return $links;
}

// Position des nächsten Bestandteils, Leerzeichen übersprungen
function cbTokenizerNext( array $tokens, int $index ): int
{
    return ( $tokens[$index + 1][0] ?? null ) === T_WHITESPACE ? $index + 2 : $index + 1;
}

// Inhalt eines Textes in Anführungszeichen, sonst null
function cbTokenizerText( array|string|null $token ): ?string
{
    return is_array($token) && $token[0] === T_CONSTANT_ENCAPSED_STRING ? substr($token[1], 1, -1) : null;
}

// Nur Templates in sichtbaren Ordnern, die der Benutzer öffnen darf
function cbTokenizerTemplateId(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    string $type,       # Art (code|query)
    string $filename    # Dateiname
): ?int
{
    $sql = "SELECT t.`id` FROM `". C_TABLEPREFIX ."template` AS t INNER JOIN `". C_TABLEPREFIX ."template_container` AS tc ON tc.`id` = t.`containerId`
        WHERE t.`filename` = ? AND t.`type` = ? AND t.`clientId` = ? AND t.`deleted` IS NULL AND tc.`visibility` = 'visible'";
    $params = [$filename, $type, $permission['clientId']];

    if( $permission['type'] == 'user' )
    {
        $folders = array_values($permission['template']['view'] ?? []);

        if( !$folders ) {
            return null;
        }

        $sql .= ' AND t.`containerId` IN('. implode(', ', array_fill(0, count($folders), '?')) .')';
        array_push($params, ...$folders);
    }

    // Ohne Datenbank bleibt der Code lesbar, nur ohne Link
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() ?: null;
    } catch( PDOException $e ) {
        error_log('PDO error: '. $e->getMessage());
        return null;
    }
}

?>
