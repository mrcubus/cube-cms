<?php

/* Einmal-Token für einen Benutzer erzeugen (z. B. Link zum Setzen eines neuen Passworts) */

// Gespeichert wird nur der SHA-256-Hash. Der Token selbst wird zurückgegeben und steht nur im
// Link der E-Mail. Ältere Tokens desselben Typs für den Benutzer werden dabei ungültig.
// Gibt den Token zurück oder null bei einem Fehler.
function cbUserTokenCreate(
    PDO $pdo,           # DB-Verbindung
    int $userId,        # cube_user.id
    string $type,       # Typ, z. B. 'passwordReset'
    int $hours,         # Gültigkeit in Stunden
    ?int $createdBy     # ugcId des Auslösers
): ?string
{
    $token = bin2hex(random_bytes(32));

    // Abgelaufene Tokens entfernen (außerhalb der Transaktion)
    include_once C_BACKEND_PATH . 'function/function.cbUserTokenCleanup.php';
    cbUserTokenCleanup($pdo);

    try {
        $pdo->beginTransaction();

        // Ältere Tokens desselben Typs entfernen (es gilt immer nur der zuletzt verschickte Link)
        $sql = "DELETE FROM `". C_TABLEPREFIX ."user_token` WHERE `userId` = :userId AND `type` = :type";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':userId' => $userId,
            ':type' => $type
        ]);

        // Neuen Token speichern (Ablaufzeit in der DB berechnen, damit die Zeitzone von PHP keine Rolle spielt)
        $sql = "INSERT INTO `". C_TABLEPREFIX ."user_token` SET `userId` = :userId, `type` = :type, `tokenHash` = :tokenHash, `expires` = NOW() + INTERVAL ". (int)$hours ." HOUR, `created` = NOW(), `createdBy` = :createdBy";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':userId' => $userId,
            ':type' => $type,
            ':tokenHash' => hash('sha256', $token),
            ':createdBy' => $createdBy
        ]);

        $pdo->commit();
    } catch (PDOException $e) {
        if( $pdo->inTransaction() ) {
            $pdo->rollBack();
        }
        error_log('PDO error cbUserTokenCreate #01: ' . $e->getMessage());
        return null;
    }

    return $token;
}

?>
