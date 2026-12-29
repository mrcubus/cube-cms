<?php

/* Link zum Bestätigen einer geänderten E-Mail-Adresse an die neue Adresse schicken */

// Die neue Adresse steht bis zur Bestätigung in cube_user.emailPending. Über den Link
// (Login\EmailConfirmController) wird sie als E-Mail-Adresse übernommen. Ohne Bestätigung wird sie nach
// Ablauf des Links wieder entfernt (siehe cbUserTokenCleanup()).
// Gibt true zurück, wenn die E-Mail verschickt wurde.
function cbEmailConfirmSend(
    PDO $pdo,           # DB-Verbindung
    int $userId,        # cube_user.id
    ?int $createdBy     # ugcId des Auslösers
): bool
{
    try {
        // Bisherige Bestätigungslinks entfernen, bevor das Aufräumen in cbUserTokenCreate() läuft:
        // Ein abgelaufener alter Link würde sonst die gerade neu vorgemerkte Adresse entfernen
        $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."user_token` WHERE `userId` = :userId AND `type` = 'emailConfirm'");
        $stmt->execute([':userId' => $userId]);

        // Neue, noch unbestätigte Adresse auslesen
        $stmt = $pdo->prepare("SELECT `emailPending` FROM `". C_TABLEPREFIX ."user` WHERE `id` = :userId LIMIT 1");
        $stmt->execute([':userId' => $userId]);
        $emailPending = $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('PDO error cbEmailConfirmSend #01: ' . $e->getMessage());
        return false;
    }

    if( empty($emailPending) ) {
        return false;
    }

    // Token erzeugen
    include_once C_BACKEND_PATH . 'function/function.cbUserTokenCreate.php';
    $token = cbUserTokenCreate($pdo, $userId, 'emailConfirm', C_PASSWORD_TOKEN_HOURS, $createdBy);

    if( is_null($token) ) {
        return false;
    }

    // E-Mail an die neue Adresse verschicken
    include_once C_BACKEND_PATH . 'function/function.cbUserMailSend.php';
    return cbUserMailSend(
        $pdo,
        $userId,
        'emailConfirm',
        C_BACKEND_URL . 'emailConfirm/?' . http_build_query(['token' => $token]),
        C_PASSWORD_TOKEN_HOURS,
        null,
        $emailPending
    );
}

?>
