<?php

/* E-Mail per SMTP verschicken (PHPMailer) */

// Zugangsdaten stehen in config.php (C_MAIL_*). Die PHPMailer-Dateien PHPMailer.php, SMTP.php und
// Exception.php liegen in include/phpmailer/.
// Gibt true zurück, wenn die E-Mail an den SMTP-Server übergeben wurde.
function cbMailSend(
    string $toEmail,    # Empfänger
    string $toName,     # Name des Empfängers (darf leer sein)
    string $subject,    # Betreff
    string $html,       # Inhalt als HTML
    string $text        # Inhalt als reiner Text (für Programme ohne HTML)
): bool
{
    // Lokale Entwicklung: E-Mail nur in die Log-Datei schreiben (siehe C_MAIL_LOG in config.php)
    if( defined('C_MAIL_LOG') && C_MAIL_LOG !== '' )
    {
        $entry = "==== " . date('Y-m-d H:i:s') . " ====\r\n"
            . "An: " . ( $toName !== '' ? $toName . ' <' . $toEmail . '>' : $toEmail ) . "\r\n"
            . "Betreff: " . $subject . "\r\n\r\n"
            . $text . "\r\n\r\n";

        if( file_put_contents(C_MAIL_LOG, $entry, FILE_APPEND | LOCK_EX) === false ) {
            error_log('cbMailSend: Mail-Log ' . C_MAIL_LOG . ' konnte nicht geschrieben werden.');
            return false;
        }

        return true;
    }

    // Ohne SMTP-Server wird nichts verschickt
    if( !defined('C_MAIL_HOST') || C_MAIL_HOST === '' ) {
        error_log('cbMailSend: Kein SMTP-Server eingerichtet (C_MAIL_HOST), E-Mail wurde nicht verschickt.');
        return false;
    }

    // PHPMailer einbinden
    $path = C_BACKEND_PATH . 'include/phpmailer/';
    foreach( ['Exception.php', 'PHPMailer.php', 'SMTP.php'] as $file )
    {
        if( !is_file($path . $file) ) {
            error_log('cbMailSend: PHPMailer-Datei fehlt: include/phpmailer/' . $file);
            return false;
        }
        require_once $path . $file;
    }

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // SMTP-Server
        $mail->isSMTP();
        $mail->Host = C_MAIL_HOST;
        $mail->Port = (int)C_MAIL_PORT;
        $mail->SMTPAuth = ( C_MAIL_USER !== '' );
        $mail->Username = C_MAIL_USER;
        $mail->Password = C_MAIL_PASSWORD;
        $mail->SMTPSecure = ( C_MAIL_SECURE === 'ssl' ) ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout = 15;

        // Hostname für EHLO und Message-ID: Domain des Absenders statt des Rechnernamens (der lokal z. B.
        // "NucBox_M6Ultra" lautet, ungültig ist und von Spamfiltern negativ bewertet wird)
        $fromDomain = substr(strrchr(C_MAIL_FROM, '@'), 1);
        if( $fromDomain !== '' ) {
            $mail->Hostname = $fromDomain;
        }
        $mail->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;

        // Keinen "X-Mailer: PHPMailer"-Header senden (wird von manchen Spamfiltern negativ bewertet)
        $mail->XMailer = null;

        // Absender und Empfänger
        $mail->setFrom(C_MAIL_FROM, C_MAIL_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        // Inhalt
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $text;

        $mail->send();
    } catch (PHPMailer\PHPMailer\Exception $e) {
        // Keine Inhalte der E-Mail ins Log schreiben (enthalten ggf. Links mit Token)
        error_log('cbMailSend: E-Mail an ' . $toEmail . ' konnte nicht verschickt werden: ' . $mail->ErrorInfo);
        return false;
    }

    return true;
}

?>
