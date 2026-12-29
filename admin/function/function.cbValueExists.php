<?php

/* Gibt es den Wert eines Feldes bereits bei einem anderen Beitrag? (Einstellung „Muss einzigartig sein“) */

// Für Koordinaten, Datum, Fließkommazahl, Ganzzahl und Upload. Text prüft cbValidateFieldText() selbst.
// Verglichen wird mit demselben Feld aller nicht privaten Beiträge und mit den übrigen Absätzen im selben
// Formular. Leere Werte gelten nie als doppelt.

function cbValueExists(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    array $container,   # Einstellungen des Containers
    array $field,       # Einstellungen des Feldes
    mixed $postId,      # Post-ID
    mixed $value,       # Wert, Aufbau wie $data['content'] in cbValidateField()
    ?array $others      # Bereits geprüfte Werte des Feldes im selben Formular: [Post-ID => Wert]
): bool
{
    $key = cbValueExistsKey($field, $value);

    if( is_null($key) ) {
        return false;
    }

    // Andere Absätze im selben Formular
    unset($others[$postId]);

    foreach( $others ?? [] as $other ) {
        if( cbValueExistsKey($field, $other) === $key ) {
            return true;
        }
    }

    $params = [
        ':clientId' => $permission['clientId'],
        ':containerId' => $container['id'],
        ':fieldId' => $field['id']
    ];

    if( $field['type'] == 'coordinates' )
    {
        // Bis auf etwa einen Meter (0.00001 Grad) derselbe Ort. Ältere Werte sind so weit gerundet, siehe Migration 018.
        $condition = "ABS(c.`lat` - :lat) < 0.00001 AND ABS(c.`lng` - :lng) < 0.00001";
        [$params[':lat'], $params[':lng']] = explode('|', $key);
    }
    elseif( $field['type'] == 'date' )
    {
        // Ältere Werte können zusätzlich Sekunden oder eine Uhrzeit enthalten
        $condition = "LEFT(c.`content`, ". strlen($key) .") = :value";
        $params[':value'] = $key;
    }
    else
    {
        $condition = ( $field['type'] == 'upload' ? "c.`hash`" : "c.`content`" ) ." = :value";
        $params[':value'] = $key;
    }

    $sql = "SELECT c.`id` FROM `". C_TABLEPREFIX ."content` AS c INNER JOIN `". C_TABLEPREFIX ."posts` AS p ON p.`id` = c.`postId` WHERE c.`clientId` = :clientId AND c.`containerId` = :containerId AND c.`fieldId` = :fieldId AND p.`workflow` != 'private' AND $condition";

    // Eigenen Post aus Abfrage ausschließen
    if( is_numeric($postId) ) {
        $sql .= " AND p.`id` != :postId";
        $params[':postId'] = $postId;
    }

    $sql .= " LIMIT 1";
    // __pre($sql, 'select', 'Gibt es bereits einen Eintrag mit diesem Wert?');

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchColumn() !== false;

    } catch (PDOException $e) {
        error_log('PDO error cbValueExists: ' . $e->getMessage());
        return false;
    }
}

// Wert in eine vergleichbare Form bringen. NULL = leer
function cbValueExistsKey( array $field, mixed $value ): ?string
{
    if( $field['type'] == 'coordinates' )
    {
        $lat = (string)( $value['lat'] ?? '' );
        $lng = (string)( $value['lng'] ?? '' );

        return ( $lat === '' || $lng === '' ) ? null : (float)$lat .'|'. (float)$lng;
    }

    if( $field['type'] == 'date' )
    {
        $time = !is_null($field['time']);
        $date = trim( ( $value['date'] ?? '' ) . ( $time ? ' '. ( $value['time'] ?? '' ) : '' ) );
        $date = $date === '' ? false : cbValidateDate($date, $time ? 'datetime' : 'date');

        // Mit Uhrzeit ohne Sekunden, so wie das Formular sie speichert
        return $date === false ? null : substr($date, 0, $time ? 16 : 10);
    }

    if( $field['type'] == 'upload' )
    {
        $file = is_array($value) ? ( $value['tmp_name'] ?? '' ) : '';

        return is_uploaded_file($file) ? hash_file('sha256', $file) : null;
    }

    return ( is_null($value) || (string)$value === '' ) ? null : (string)$value;
}

?>
