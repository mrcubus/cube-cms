<?php

/* Code der Zwei-Faktor-Anmeldung prüfen (Authenticator-App oder Notfall-Code) */

// Ein richtiger Code ist danach verbraucht. Der eigene Zähler sperrt nach zu vielen Fehlversuchen; ein richtiges
// Passwort setzt ihn nicht zurück, nur ein richtiger Code. Beim Sperren erhält das Konto eine E-Mail, denn wer
// bis hierher kommt, kennt das Passwort.
// Gibt die Fehlermeldung zurück oder null, wenn der Code richtig ist.
function cbTwoFactorCheck(
    PDO $pdo,           # DB-Verbindung
    array $lang,        # Sprachdatei
    array $twoFactor,   # Eintrag aus cbTwoFactorRead()
    mixed $code         # Eingegebener Code
): ?string
{
    $userId = (int)$twoFactor['userId'];
    $code = is_string($code) ? preg_replace('/[\s\-]+/', '', $code) : '';
    if( $code === '' ) {
        return $lang['twoFactor']['error']['empty'];
    }

    include_once C_BACKEND_PATH . 'function/function.cbTotp.php';
    include_once C_BACKEND_PATH . 'function/function.cbTotpEncrypt.php';
    include_once C_BACKEND_PATH . 'function/function.cbLoginAttemptCount.php';

    // Name des Zählers mit nicht erratbarem Teil (siehe cbPasswordCurrentCheck)
    $identifier = 'totp:' . hash('sha256', $userId . '|' . $twoFactor['secret']);
    $lockMessage = sprintf( $lang['user']['error'][28], C_LOGIN_LOCK_MINUTES_ACCOUNT );

    try {
        // Versuch VOR der Prüfung zählen. Gesperrt: Code gar nicht erst prüfen
        $locked = cbLoginAttemptCount($pdo, $identifier, C_LOGIN_MAX_ATTEMPTS_ACCOUNT, C_LOGIN_LOCK_MINUTES_ACCOUNT);

        if( !$locked )
        {
            $valid = false;

            // Code der App. Das UPDATE verhindert, dass derselbe oder ein älterer Code ein zweites Mal gilt,
            // auch bei gleichzeitigen Anfragen.
            if( preg_match('/^\d{6}$/', $code) )
            {
                $secret = cbTotpDecrypt($twoFactor['secret'], $userId);
                if( is_null($secret) ) {
                    error_log('cbTwoFactorCheck: Schlüssel von Benutzer ' . $userId . ' lässt sich nicht entschlüsseln (C_SALT geändert?).');
                }

                $step = is_null($secret) ? null : cbTotpMatch($secret, $code);
                if( !is_null($step) )
                {
                    $sql = "UPDATE `". C_TABLEPREFIX ."user_totp` SET `lastStep` = :step WHERE `userId` = :userId AND `secret` = :secret AND `lastStep` < :stepUsed";
                    // __pre($sql, 'update', '#01 - Code als benutzt merken');
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':step' => $step, ':userId' => $userId, ':secret' => $twoFactor['secret'], ':stepUsed' => $step]);
                    $valid = ( $stmt->rowCount() === 1 );
                }
            }

            // Notfall-Code: durch das Löschen nur einmal gültig
            elseif( !is_null($hash = cbRecoveryHash($code, $userId)) )
            {
                $sql = "DELETE FROM `". C_TABLEPREFIX ."user_recovery` WHERE `userId` = :userId AND `codeHash` = :codeHash";
                // __pre($sql, 'delete', '#02 - Notfall-Code einlösen');
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':userId' => $userId, ':codeHash' => $hash]);
                $valid = ( $stmt->rowCount() === 1 );
            }

            if( $valid )
            {
                $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."login_attempts` WHERE `identifier` = :identifier");
                $stmt->execute([':identifier' => $identifier]);
                return null;
            }
        }

        // Letzter erlaubter Versuch verbraucht: sofort sperren. `attempts` springt dabei über den Bereich der
        // Bedingung hinaus, deshalb verschickt auch bei gleichzeitigen Anfragen nur eine die E-Mail.
        $max = (int)C_LOGIN_MAX_ATTEMPTS_ACCOUNT;
        $sql = "UPDATE `". C_TABLEPREFIX ."login_attempts`
                SET `lockedUntil` = COALESCE(`lockedUntil`, NOW() + INTERVAL :lockMinutes MINUTE), `attempts` = :attempts
                WHERE `identifier` = :identifier AND `attempts` BETWEEN :min AND :max";
        // __pre($sql, 'update', '#03 - Sperren');
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':lockMinutes' => C_LOGIN_LOCK_MINUTES_ACCOUNT, ':attempts' => $max + 2, ':identifier' => $identifier, ':min' => $max, ':max' => $max + 1]);

        if( $stmt->rowCount() === 1 )
        {
            include_once C_BACKEND_PATH . 'function/function.cbUserMailSend.php';
            cbUserMailSend($pdo, $userId, 'twoFactor', intro: 'locked');
            return $lockMessage;
        }

        return $locked ? $lockMessage : $lang['twoFactor']['error']['code'];
    } catch (PDOException $e) {
        error_log('PDO error cbTwoFactorCheck #01: ' . $e->getMessage());
        return $lang['user']['error'][25];
    }
}

?>