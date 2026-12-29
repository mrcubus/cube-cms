<?php

/* E-Mail an einen Benutzer in seiner Sprache schicken (Einladung, Passwort-Link, Bestätigung, Info) */

// Die Texte stehen in der Sprachdatei unter $lang[<Abschnitt>]['mail']: subject, greeting,
// greetingNoName, <intro> sowie optional button, linkHint, valid und ignore. Platzhalter in den
// Texten: {hours} (Gültigkeit des Links), {client} (Name des Mandanten), {email} (Empfänger-Adresse).
// Fehlt der Abschnitt in der Sprache des Benutzers, werden die englischen Texte verwendet.
// Gibt true zurück, wenn die E-Mail verschickt wurde.
function cbUserMailSend(
    PDO $pdo,                   # DB-Verbindung
    int $userId,                # cube_user.id
    string $section,            # Abschnitt der Sprachdatei, z. B. 'invite'
    ?string $url = null,        # Link für den Button (null = ohne Button)
    ?int $hours = null,         # Gültigkeit des Links in Stunden (für {hours})
    ?int $clientId = null,      # Mandant (für {client})
    ?string $toEmail = null,    # Abweichende Empfänger-Adresse (z. B. neue, noch unbestätigte Adresse)
    string $intro = 'intro'     # Schlüssel des Einleitungstexts
): bool
{
    // Empfänger, seine Sprache und ggf. den Namen des Mandanten auslesen
    try {
        $sql = "SELECT u.`email`, u.`firstname`, u.`lastname`, l.`htmlLang` FROM `". C_TABLEPREFIX ."user` AS u LEFT JOIN `". C_TABLEPREFIX ."languages` AS l ON l.`id` = u.`language` AND l.`status` = 1 WHERE u.`id` = :userId LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':userId' => $userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $clientName = '';
        if( !is_null($clientId) )
        {
            $sql = "SELECT `name` FROM `". C_TABLEPREFIX ."client` WHERE `id` = :clientId AND `deleted` IS NULL LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':clientId' => $clientId]);
            $clientName = (string)$stmt->fetchColumn();
        }
    } catch (PDOException $e) {
        error_log('PDO error cbUserMailSend #01: ' . $e->getMessage());
        return false;
    }

    $toEmail = $toEmail ?? ( $user['email'] ?? '' );

    if( !$user || $toEmail === '' ) {
        return false;
    }

    // Sprachdatei des Empfängers laden (ohne Sprache: Standardsprache; gibt es sie nicht oder fehlen
    // Texte: Englisch). Die Sprachdatei setzt die Locale, deshalb wird die bisherige danach wiederhergestellt.
    $locale = setlocale(LC_ALL, 0);

    include_once C_BACKEND_PATH . 'function/function.cbLanguageLoad.php';
    $langCode = !empty($user['htmlLang']) ? $user['htmlLang'] : C_DEFAULTLANG;
    $lang = cbLanguageLoad($langCode);

    if( $locale !== false ) {
        setlocale(LC_ALL, $locale);
    }

    if( !isset($lang[$section]['mail']['subject'], $lang[$section]['mail'][$intro]) ) {
        error_log('cbUserMailSend: Texte für "' . $section . '" fehlen in der Sprachdatei ' . $langCode . '.');
        return false;
    }

    // Platzhalter ersetzen
    $replace = [
        '{hours}' => (string)( $hours ?? '' ),
        '{client}' => $clientName,
        '{email}' => $toEmail
    ];
    $text = array_map(fn($value) => is_string($value) ? strtr($value, $replace) : $value, $lang[$section]['mail']);

    // Inhalt der E-Mail
    $name = trim($user['firstname'] . ' ' . $user['lastname']);
    $greeting = ( $name !== '' ) ? sprintf($text['greeting'], $name) : $text['greetingNoName'];

    // Hinweise unter dem Link (Gültigkeit, "ignorieren")
    $footer = trim( ( $text['valid'] ?? '' ) . ' ' . ( $text['ignore'] ?? '' ) );

    $html = '<!DOCTYPE html>
<html lang="' . cbHtml($langCode) . '">
<head><meta charset="utf-8"><title>' . cbHtml($text['subject']) . '</title></head>
<body style="margin:0;padding:24px;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#222;">
<div style="max-width:520px;margin:0 auto;background:#fff;border-radius:6px;padding:32px;">
<p>' . cbHtml($greeting) . '</p>
<p>' . cbHtml($text[$intro]) . '</p>';

    $plain = $greeting . "\n\n" . $text[$intro] . "\n\n";

    if( !is_null($url) )
    {
        $html .= '
<p style="margin:28px 0;"><a href="' . cbHtml($url) . '" style="display:inline-block;background:#1e6fd9;color:#fff;text-decoration:none;padding:12px 22px;border-radius:4px;font-weight:bold;">' . cbHtml($text['button'] ?? $url) . '</a></p>
<p style="font-size:13px;color:#555;">' . cbHtml($text['linkHint'] ?? '') . '<br><a href="' . cbHtml($url) . '" style="color:#1e6fd9;word-break:break-all;">' . cbHtml($url) . '</a></p>';

        $plain .= $url . "\n\n";
    }

    if( $footer !== '' )
    {
        $html .= '
<p style="font-size:13px;color:#555;">' . cbHtml($footer) . '</p>';

        $plain .= $footer . "\n";
    }

    $html .= '
</div>
</body>
</html>';

    include_once C_BACKEND_PATH . 'function/function.cbMailSend.php';
    return cbMailSend($toEmail, $name, $text['subject'], $html, $plain);
}

?>
