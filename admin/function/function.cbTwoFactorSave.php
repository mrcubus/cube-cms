<?php

/* Zwei-Faktor-Anmeldung einschalten, ausschalten und neue Notfall-Codes erzeugen */

// Zehn Notfall-Codes (je 50 Bit Zufall) speichern und zum einmaligen Anzeigen zurückgeben. Bisherige werden ungültig.
// Nur innerhalb einer Transaktion aufrufen.
function cbRecoveryCreate(
    PDO $pdo,       # DB-Verbindung
    int $userId     # user.id
): array
{
    include_once C_BACKEND_PATH . 'function/function.cbTotp.php';
    include_once C_BACKEND_PATH . 'function/function.cbTotpEncrypt.php';

    $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."user_recovery` WHERE `userId` = :userId");
    $stmt->execute([':userId' => $userId]);

    $stmt = $pdo->prepare("INSERT INTO `". C_TABLEPREFIX ."user_recovery` SET `userId` = :userId, `codeHash` = :codeHash");
    $codes = [];
    for( $i = 0; $i < 10; $i++ )
    {
        $code = substr(cbTotpBase32(random_bytes(7)), 0, 10);
        $stmt->execute([':userId' => $userId, ':codeHash' => cbRecoveryHash($code, $userId)]);
        $codes[] = substr($code, 0, 5) . '-' . substr($code, 5);
    }

    return $codes;
}

// Einschalten. Beendet die anderen Anmeldungen des Kontos, denn sie kamen ohne Code zustande.
// Gibt die Notfall-Codes zurück oder null bei einem Fehler (auch wenn bereits eingeschaltet).
function cbTwoFactorEnable(
    PDO $pdo,           # DB-Verbindung
    int $userId,        # user.id
    int $ugcId,         # Aktuelle Anmeldung, bleibt bestehen
    string $encrypted,  # Verschlüsselter Schlüssel (cbTotpEncrypt)
    int $step           # Zeitabschnitt des Codes, mit dem bestätigt wurde
): ?array
{
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("INSERT INTO `". C_TABLEPREFIX ."user_totp` SET `userId` = :userId, `secret` = :secret, `lastStep` = :step, `created` = NOW()");
        $stmt->execute([':userId' => $userId, ':secret' => $encrypted, ':step' => $step]);

        $codes = cbRecoveryCreate($pdo, $userId);

        $stmt = $pdo->prepare("UPDATE `". C_TABLEPREFIX ."user_group_client` SET `session` = NULL WHERE `userId` = :userId AND `id` != :ugcId");
        $stmt->execute([':userId' => $userId, ':ugcId' => $ugcId]);

        $pdo->commit();
    } catch (PDOException $e) {
        if( $pdo->inTransaction() ) {
            $pdo->rollBack();
        }
        error_log('PDO error cbTwoFactorEnable #01: ' . $e->getMessage());
        return null;
    }

    include_once C_BACKEND_PATH . 'function/function.cbUserMailSend.php';
    cbUserMailSend($pdo, $userId, 'twoFactor', intro: 'enabled');

    return $codes;
}

// Neue Notfall-Codes. null = Fehler
function cbTwoFactorCodes(
    PDO $pdo,       # DB-Verbindung
    int $userId     # user.id
): ?array
{
    try {
        $pdo->beginTransaction();
        $codes = cbRecoveryCreate($pdo, $userId);
        $pdo->commit();
        return $codes;
    } catch (PDOException $e) {
        if( $pdo->inTransaction() ) {
            $pdo->rollBack();
        }
        error_log('PDO error cbTwoFactorCodes #01: ' . $e->getMessage());
        return null;
    }
}

// Ausschalten (im eigenen Profil oder durch einen Administrator). Verschickt eine E-Mail an das Konto.
function cbTwoFactorDisable(
    PDO $pdo,           # DB-Verbindung
    int $userId,        # user.id
    string $mail        # Text der E-Mail: 'disabled' (selbst) oder 'reset' (Administrator)
): bool
{
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."user_recovery` WHERE `userId` = :userId");
        $stmt->execute([':userId' => $userId]);

        $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."user_totp` WHERE `userId` = :userId");
        $stmt->execute([':userId' => $userId]);
        $deleted = ( $stmt->rowCount() === 1 );

        $pdo->commit();
    } catch (PDOException $e) {
        if( $pdo->inTransaction() ) {
            $pdo->rollBack();
        }
        error_log('PDO error cbTwoFactorDisable #01: ' . $e->getMessage());
        return false;
    }

    if( $deleted ) {
        include_once C_BACKEND_PATH . 'function/function.cbUserMailSend.php';
        cbUserMailSend($pdo, $userId, 'twoFactor', intro: $mail);
    }

    return true;
}

?>