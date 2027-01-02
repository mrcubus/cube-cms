<?php

// Ausgabe des Installers: Seitenrahmen und die Inhalte der einzelnen Schritte

function ciRenderPage(string $view, array $steps, array $state, array $errors): void
{
    $stepKeys = array_keys($steps);
    $current = array_search($view, $stepKeys, true);
?>
<!DOCTYPE html>
<html lang="<?php echo ciLanguage(); ?>">
<head>
<meta charset="UTF-8">
<meta name="robots" content="noindex, nofollow">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Installation – CUBE CMS</title>
<link rel="stylesheet" href="../admin/css/style.css">
<link rel="stylesheet" href="css/install.css">
<link rel="shortcut icon" href="../admin/img/favicon.png">
</head>
<body>
<div class="install">
    <nav class="install-languages" aria-label="<?php echo ciHtml(ciText('Sprache des Assistenten')); ?>">
<?php foreach( ciWizardLanguages() as $code => $name ) { ?>
        <?php echo $code === ciLanguage() ? '<span aria-current="true">' . ciHtml($name) . '</span>' : '<a href="./?' . ( $current !== false ? 'step=' . ciHtml($view) . '&amp;' : '' ) . 'lang=' . $code . '" lang="' . $code . '">' . ciHtml($name) . '</a>'; ?>

<?php } ?>
    </nav>
    <img class="install-logo" src="../admin/img/logo.svg" alt="CUBE CMS">
<?php if( $current !== false ) { ?>
    <ol class="install-steps">
<?php foreach( $stepKeys as $i => $key ) {
        $class = ( $i === $current ) ? 'is-current' : ( $i <= $state['reached'] ? 'is-done' : '' );
        $label = '<span class="install-step-number">' . ( $i + 1 ) . '</span><span class="install-step-label">' . ciHtml($steps[$key]) . '</span>';
?>
        <li class="<?php echo $class; ?>"><?php echo ( $i <= $state['reached'] && $i !== $current ) ? '<a href="./?step=' . $key . '">' . $label . '</a>' : $label; ?></li>
<?php } ?>
    </ol>
<?php } ?>
    <div class="install-content">
<?php if( !empty($errors) ) { ?>
        <ul class="install-errors" role="alert">
<?php foreach( $errors as $error ) { ?>
            <li><?php echo ciHtml($error); ?></li>
<?php } ?>
        </ul>
<?php }

    match($view) {
        'check'    => ciViewCheck(),
        'database' => ciViewDatabase($state),
        'account'  => ciViewAccount($state),
        'settings' => ciViewSettings($state),
        'summary'  => ciViewSummary($state),
        'done'     => ciViewDone($state),
        default    => ciViewLocked(),
    };
?>
    </div>
    <p class="install-footer">CUBE CMS – Installation</p>
</div>
</body>
</html>
<?php
}

// Navigation am Ende eines Formulars
function ciFormButtons(?string $back, ?string $label = null, bool $disabled = false): void
{
    $label ??= ciText('Weiter');
?>
            <div class="install-buttons">
<?php if( $back !== null ) { ?>
                <a class="btn btn-ghost btn-grey" href="./?step=<?php echo ciHtml($back); ?>"><?php echo ciText('Zurück'); ?></a>
<?php } else { ?>
                <span></span>
<?php } ?>
                <button type="submit" class="btn btn-blue"<?php echo $disabled ? ' disabled' : ''; ?>><?php echo ciHtml($label); ?></button>
            </div>
<?php
}

// Eingabefeld mit Beschriftung und Hinweis
function ciField(string $name, string $label, string $value, string $type = 'text', string $hint = '', array $attributes = []): void
{
    $attr = '';
    foreach( $attributes as $key => $val ) {
        $attr .= ' ' . $key . ( $val === true ? '' : '="' . ciHtml($val) . '"' );
    }
?>
            <div class="install-field">
                <label for="<?php echo ciHtml($name); ?>"><?php echo ciHtml($label); ?></label>
                <input class="form-input" id="<?php echo ciHtml($name); ?>" name="<?php echo ciHtml($name); ?>" type="<?php echo ciHtml($type); ?>" value="<?php echo ciHtml($value); ?>"<?php echo $attr; ?>>
<?php if( $hint !== '' ) { ?>
                <small><?php echo ciHtml($hint); ?></small>
<?php } ?>
            </div>
<?php
}

// Warnung, wenn die Website ohne HTTPS laufen soll
function ciInsecureNote(string $url): void
{
    if( !ciIsInsecureUrl($url) ) {
        return;
    }
?>
            <div class="install-note is-warn">
                <p><strong><?php echo ciText('Die Adresse der Website beginnt mit http://.'); ?></strong> <?php echo ciText('Passwörter und Inhalte werden dann unverschlüsselt übertragen und können mitgelesen werden.'); ?></p>
                <p><?php echo ciText('Wenn Ihr Server HTTPS unterstützt, tragen Sie die Adresse in den Einstellungen mit https:// ein. Ein Zertifikat erhalten Sie bei Ihrem Hoster, oft kostenlos.'); ?></p>
            </div>
<?php
}

// Schritt 1: Systemprüfung
function ciViewCheck(): void
{
    $checks = ciSystemChecks(ciDetectFrontendUrl());
    $hasErrors = ciChecksHaveErrors($checks);

    $groups = [];
    foreach( $checks as $check ) {
        $groups[$check['group']][] = $check;
    }
?>
        <h1><?php echo ciText('Willkommen'); ?></h1>
        <p><?php echo ciText('Dieser Assistent richtet CUBE CMS auf Ihrem Server ein. Zuerst wird geprüft, ob der Server alle Voraussetzungen erfüllt.'); ?></p>
<?php foreach( $groups as $group => $items ) { ?>
        <h2><?php echo ciHtml($group); ?></h2>
        <ul class="install-checks">
<?php foreach( $items as $item ) { ?>
            <li class="is-<?php echo $item['status']; ?>">
                <span class="install-check-label"><?php echo ciHtml($item['label']); ?></span>
                <small><?php echo ciHtml($item['info']); ?></small>
            </li>
<?php } ?>
        </ul>
<?php } ?>
<?php if( $hasErrors ) { ?>
        <p class="install-note is-error"><?php echo ciText('Rot markierte Punkte müssen behoben werden, bevor die Installation fortgesetzt werden kann. Wenden Sie sich bei Bedarf an Ihren Hoster.'); ?></p>
<?php } else { ?>
        <p class="install-note"><?php echo ciText('Gelb markierte Punkte sind Hinweise. Die Installation ist trotzdem möglich.'); ?></p>
<?php } ?>
        <form method="post" action="./?step=check">
            <input type="hidden" name="token" value="<?php echo ciHtml(ciToken()); ?>">
            <div class="install-buttons">
                <a class="btn btn-ghost btn-grey" href="./?step=check"><?php echo ciText('Erneut prüfen'); ?></a>
                <button type="submit" class="btn btn-blue"<?php echo $hasErrors ? ' disabled' : ''; ?>><?php echo ciText('Weiter'); ?></button>
            </div>
        </form>
<?php
}

// Schritt 2: Datenbank
function ciViewDatabase(array $state): void
{
    $db = $state['dbForm'] ?? $state['db'] ?? ['host' => 'localhost', 'name' => '', 'user' => '', 'prefix' => 'cube_', 'create' => false];
    $hasPassword = isset($state['db']['password']);
?>
        <h1><?php echo ciText('Datenbank'); ?></h1>
        <p><?php echo ciText('CUBE CMS speichert seine Daten in einer MariaDB- oder MySQL-Datenbank. Die Zugangsdaten erhalten Sie von Ihrem Hoster.'); ?></p>
        <form method="post" action="./?step=database" autocomplete="off">
            <input type="hidden" name="token" value="<?php echo ciHtml(ciToken()); ?>">
<?php
    ciField('db_host', 'Host', $db['host'], 'text', ciText('Meist „localhost“. Abweichender Port mit Doppelpunkt, z. B. „localhost:3307“.'), ['required' => true]);
    ciField('db_name', ciText('Name der Datenbank'), $db['name'], 'text', '', ['required' => true]);
    ciField('db_user', ciText('Benutzer'), $db['user'], 'text', '', ['required' => true]);
    ciField('db_password', ciText('Passwort'), '', 'password', $hasPassword ? ciText('Leer lassen, um das bereits eingegebene Passwort zu behalten.') : '', ['autocomplete' => 'new-password']);
    ciField('db_prefix', ciText('Tabellenpräfix'), $db['prefix'], 'text', ciText('Wird allen Tabellen vorangestellt. So können mehrere Installationen eine Datenbank teilen.'));
?>
<?php if( $hasPassword ) { ?>
            <input type="hidden" name="db_password_keep" value="1">
<?php } ?>
            <label class="install-checkbox">
                <input type="checkbox" name="db_create" value="1"<?php echo !empty($db['create']) ? ' checked' : ''; ?>>
                <span><?php echo ciText('Datenbank anlegen, falls sie noch nicht existiert'); ?> <small><?php echo ciText('(erfordert entsprechende Rechte; bei den meisten Hostern legt man die Datenbank im Kundenmenü an)'); ?></small></span>
            </label>
<?php ciFormButtons('check', ciText('Verbindung prüfen und weiter')); ?>
        </form>
<?php
}

// Schritt 3: Superadmin und erster Mandant
function ciViewAccount(array $state): void
{
    $a = $state['accountForm'] ?? $state['account'] ?? [
        'firstname' => '', 'lastname' => '', 'email' => '',
        'clientName' => '', 'clientDomain' => ciDetectDomain(),
        'adminFirstname' => '', 'adminLastname' => '', 'adminEmail' => '',
    ];
    $hasPassword = !empty($state['account']['passwordHash']);
    $hasAdminPassword = !empty($state['account']['adminPasswordHash']);
?>
        <h1><?php echo ciHtml(ciText('Zugang & Mandant')); ?></h1>
        <form method="post" action="./?step=account" autocomplete="off">
            <input type="hidden" name="token" value="<?php echo ciHtml(ciToken()); ?>">
            <h2>Superadmin</h2>
            <p><?php echo ciText('Der Superadmin hat Zugriff auf alle Mandanten und alle Einstellungen.'); ?></p>
            <div class="install-row">
<?php
    ciField('firstname', ciText('Vorname'), $a['firstname'], 'text', '', ['required' => true, 'maxlength' => '200']);
    ciField('lastname', ciText('Nachname'), $a['lastname'], 'text', '', ['required' => true, 'maxlength' => '200']);
?>
            </div>
<?php
    ciField('email', ciText('E-Mail-Adresse'), $a['email'], 'email', ciText('Dient zur Anmeldung.'), ['required' => true, 'maxlength' => '200', 'autocomplete' => 'username']);
?>
            <div class="install-row">
<?php
    ciField('password', ciText('Passwort'), '', 'password', '', ['autocomplete' => 'new-password'] + ( $hasPassword ? [] : ['required' => true] ));
    ciField('password_repeat', ciText('Passwort wiederholen'), '', 'password', '', ['autocomplete' => 'new-password'] + ( $hasPassword ? [] : ['required' => true] ));
?>
            </div>
            <small class="install-hint"><?php echo $hasPassword ? ciText('Leer lassen, um das bereits eingegebene Passwort zu behalten.') . ' ' : ''; ?><?php echo ciText('Mindestens 8 Zeichen mit Groß- und Kleinbuchstaben, Zahl und Sonderzeichen.'); ?></small>

            <h2><?php echo ciText('Erster Mandant'); ?></h2>
            <p><?php echo ciText('Ein Mandant ist ein eigener Bereich mit Inhalten, Templates und Benutzern – z. B. eine Website. Weitere Mandanten können später angelegt werden.'); ?></p>
<?php
    ciField('client_name', 'Name', $a['clientName'], 'text', ciText('Z. B. der Name der Website oder Firma.'), ['required' => true, 'maxlength' => '200']);
    ciField('client_domain', 'Domain (optional)', $a['clientDomain'], 'text', ciText('Ohne http:// und ohne Pfad, z. B. „beispiel.de“.'));
?>

            <h2><?php echo ciText('Administrator des Mandanten'); ?></h2>
            <p><?php echo ciText('Mit diesem Konto richten Sie den Mandanten ein: Struktur, Rollen, Workflows, Benutzer und API-Zugänge. Es ist ein eigenes Konto mit eigener E-Mail-Adresse; der Superadmin verwaltet nur die Mandanten.'); ?></p>
            <div class="install-row">
<?php
    ciField('admin_firstname', ciText('Vorname'), $a['adminFirstname'], 'text', '', ['required' => true, 'maxlength' => '200']);
    ciField('admin_lastname', ciText('Nachname'), $a['adminLastname'], 'text', '', ['required' => true, 'maxlength' => '200']);
?>
            </div>
<?php
    ciField('admin_email', ciText('E-Mail-Adresse'), $a['adminEmail'], 'email', ciText('Muss sich von der des Superadmins unterscheiden.'), ['required' => true, 'maxlength' => '200']);
?>
            <div class="install-row">
<?php
    ciField('admin_password', ciText('Passwort'), '', 'password', '', ['autocomplete' => 'new-password'] + ( $hasAdminPassword ? [] : ['required' => true] ));
    ciField('admin_password_repeat', ciText('Passwort wiederholen'), '', 'password', '', ['autocomplete' => 'new-password'] + ( $hasAdminPassword ? [] : ['required' => true] ));
?>
            </div>
            <small class="install-hint"><?php echo $hasAdminPassword ? ciText('Leer lassen, um das bereits eingegebene Passwort zu behalten.') . ' ' : ''; ?><?php echo ciText('Gleiche Regeln wie beim Superadmin.'); ?></small>
<?php
    ciFormButtons('database');
?>
        </form>
<?php
}

// Schritt 4: Einstellungen
function ciViewSettings(array $state): void
{
    $s = $state['settingsForm'] ?? $state['settings'] ?? null;
    if( $s === null )
    {
        $ssl = extension_loaded('openssl') ? ciDetectSslPath() : null;
        $s = [
            'frontendUrl'  => ciDetectFrontendUrl(),
            'frontendPath' => ciRoot(),
            'language'     => ciLanguage() === 'de' ? 'de-DE' : 'en-GB',
            'timezone'     => in_array(date_default_timezone_get(), ['UTC', ''], true) ? 'Europe/Berlin' : date_default_timezone_get(),
            'sslPath'      => $ssl ?? '',
            'mailHost'     => '',
            'mailPort'     => '465',
            'mailSecure'   => 'ssl',
            'mailUser'     => '',
            'mailFrom'     => '',
            'mailFromName' => 'CUBE CMS',
            'mapsKey'      => '',
        ];
    }
    $hasMailPassword = !empty($state['settings']['mailPassword']);
?>
        <h1><?php echo ciText('Einstellungen'); ?></h1>
        <form method="post" action="./?step=settings" autocomplete="off">
            <input type="hidden" name="token" value="<?php echo ciHtml(ciToken()); ?>">

            <h2><?php echo ciText('Adresse &amp; Ordner'); ?></h2>
<?php
    ciField('frontend_url', ciText('Adresse der Website'), $s['frontendUrl'], 'url', ciText('Unter dieser Adresse liegt das CMS. Die Verwaltung ist dann unter …/admin/ erreichbar.'), ['required' => true]);
    ciInsecureNote($s['frontendUrl']);
    ciField('frontend_path', ciText('Hauptordner auf dem Server'), $s['frontendPath'], 'text', ciText('Wurde automatisch erkannt und muss normalerweise nicht geändert werden.'), ['required' => true]);
?>

            <h2><?php echo ciText('Sprache &amp; Zeit'); ?></h2>
            <div class="install-row">
                <div class="install-field">
                    <label for="language"><?php echo ciText('Standard-Sprache'); ?></label>
                    <select class="form-select" id="language" name="language">
<?php foreach( ciLanguages() as $code => $name ) { ?>
                        <option value="<?php echo $code; ?>"<?php echo $s['language'] === $code ? ' selected' : ''; ?>><?php echo ciHtml($name); ?></option>
<?php } ?>
                    </select>
                </div>
                <div class="install-field">
                    <label for="timezone"><?php echo ciText('Zeitzone'); ?></label>
                    <select class="form-select" id="timezone" name="timezone">
<?php foreach( DateTimeZone::listIdentifiers() as $zone ) { ?>
                        <option<?php echo $s['timezone'] === $zone ? ' selected' : ''; ?>><?php echo ciHtml($zone); ?></option>
<?php } ?>
                    </select>
                </div>
            </div>

            <h2><?php echo ciText('E-Mail-Versand (optional)'); ?></h2>
            <p><?php echo ciText('Für Einladungen und das Zurücksetzen von Passwörtern. Ohne SMTP-Server werden keine E-Mails verschickt; die Angaben lassen sich später in admin/include/config.php ergänzen.'); ?></p>
            <div class="install-row">
<?php
    ciField('mail_host', ciText('SMTP-Server'), $s['mailHost'], 'text', '', ['placeholder' => ciText('smtp.beispiel.de')]);
    ciField('mail_port', 'Port', (string)$s['mailPort'], 'text', '', ['inputmode' => 'numeric']);
?>
                <div class="install-field">
                    <label for="mail_secure"><?php echo ciText('Verschlüsselung'); ?></label>
                    <select class="form-select" id="mail_secure" name="mail_secure">
                        <option value="ssl"<?php echo $s['mailSecure'] === 'ssl' ? ' selected' : ''; ?>>SSL (Port 465)</option>
                        <option value="tls"<?php echo $s['mailSecure'] === 'tls' ? ' selected' : ''; ?>>STARTTLS (Port 587)</option>
                    </select>
                </div>
            </div>
            <div class="install-row">
<?php
    ciField('mail_user', ciText('Benutzer'), $s['mailUser'], 'text', '', ['autocomplete' => 'off']);
    ciField('mail_password', ciText('Passwort'), '', 'password', $hasMailPassword ? ciText('Leer lassen, um das bereits eingegebene Passwort zu behalten.') : '', ['autocomplete' => 'new-password']);
?>
            </div>
<?php if( $hasMailPassword ) { ?>
            <input type="hidden" name="mail_password_keep" value="1">
<?php } ?>
            <div class="install-row">
<?php
    ciField('mail_from', ciText('Absender-Adresse'), $s['mailFrom'], 'email', '', ['placeholder' => ciText('noreply@beispiel.de')]);
    ciField('mail_from_name', ciText('Absender-Name'), $s['mailFromName'], 'text');
?>
            </div>

            <details class="install-advanced"<?php echo ( $s['sslPath'] !== '' || $s['mapsKey'] !== '' ) ? ' open' : ''; ?>>
                <summary><?php echo ciText('Erweitert'); ?></summary>
<?php
    ciField('ssl_path', ciText('Pfad zur openssl.cnf'), $s['sslPath'], 'text', ciText('Nur nötig, wenn OpenSSL ohne Angabe keine Schlüssel erzeugen kann (z. B. unter Windows/XAMPP). Sonst leer lassen.'));
    ciField('maps_key', ciText('Google-Maps-API-Schlüssel'), $s['mapsKey'], 'text', 'Optional.');
?>
            </details>
<?php ciFormButtons('account'); ?>
        </form>
<?php
}

// Schritt 5: Zusammenfassung und Installation
function ciViewSummary(array $state): void
{
    $db = $state['db'];
    $a  = $state['account'];
    $s  = $state['settings'];

    $rows = [
        ciText('Datenbank')      => ciText('%1$s auf %2$s', $db['name'], $db['host']) . ( $db['create'] ? ' ' . ciText('(wird angelegt)') : '' ),
        ciText('Tabellenpräfix') => $db['prefix'] !== '' ? $db['prefix'] : ciText('(keins)'),
        'Superadmin'     => $a['firstname'] . ' ' . $a['lastname'] . ' <' . $a['email'] . '>',
        ciText('Mandant')        => $a['clientName'] . ( $a['clientDomain'] !== '' ? ' (' . $a['clientDomain'] . ')' : '' ),
        'Administrator'  => ciText('%1$s in der Gruppe „%2$s“', $a['adminFirstname'] . ' ' . $a['adminLastname'] . ' <' . $a['adminEmail'] . '>', ciText('Administratoren')),
        'Website'        => $s['frontendUrl'],
        ciText('Verwaltung')     => $s['frontendUrl'] . 'admin/',
        ciText('Hauptordner')    => $s['frontendPath'],
        ciText('Sprache / Zeit') => $s['language'] . ' / ' . $s['timezone'],
        ciText('E-Mail')         => $s['mailHost'] !== '' ? ciText('%1$s als %2$s', $s['mailHost'] . ':' . $s['mailPort'], $s['mailFrom']) : ciText('kein Versand'),
    ];
?>
        <h1>Installation</h1>
        <p><?php echo ciText('Bitte prüfen Sie die Angaben. Mit „Jetzt installieren“ werden die Tabellen angelegt, der Superadmin, der erste Mandant und sein Administrator erstellt und die Konfiguration gespeichert.'); ?></p>
        <table class="install-summary">
<?php foreach( $rows as $label => $value ) { ?>
            <tr><th><?php echo ciHtml($label); ?></th><td><?php echo ciHtml($value); ?></td></tr>
<?php } ?>
        </table>
<?php ciInsecureNote($s['frontendUrl']); ?>
        <form method="post" action="./?step=summary" class="install-run">
            <input type="hidden" name="token" value="<?php echo ciHtml(ciToken()); ?>">
            <input type="hidden" name="action" value="install">
<?php ciFormButtons('settings', ciText('Jetzt installieren')); ?>
        </form>
<?php
}

// Abschluss
function ciViewDone(array $state): void
{
?>
        <h1><?php echo ciText('Installation abgeschlossen'); ?></h1>
<?php if( empty($state['configWritten']) ) { ?>
        <div class="install-note is-warn">
            <p><?php echo ciText('<strong>Die Konfigurationsdatei konnte nicht gespeichert werden</strong>, weil der Ordner admin/include/ nicht beschreibbar ist.'); ?></p>
            <p><?php echo ciText('Bitte laden Sie die Datei jetzt herunter und legen Sie sie per FTP als <code>admin/include/config.php</code> auf den Server. Sie enthält das Datenbank-Passwort – nicht weitergeben.'); ?></p>
            <form method="post" action="./">
                <input type="hidden" name="token" value="<?php echo ciHtml(ciToken()); ?>">
                <input type="hidden" name="action" value="download">
                <button type="submit" class="btn btn-blue"><?php echo ciText('config.php herunterladen'); ?></button>
            </form>
        </div>
<?php } ?>
        <p><?php echo ciText('CUBE CMS ist eingerichtet. Sie können sich jetzt anmelden:'); ?></p>
        <ul class="install-accounts">
            <li><?php echo ciText('als <strong>Administrator</strong> des ersten Mandanten mit <strong>%s</strong> – zum Einrichten von Struktur, Benutzern und Inhalten,', ciHtml($state['adminEmail'] ?? '')); ?></li>
            <li><?php echo ciText('als <strong>Superadmin</strong> mit <strong>%s</strong> – zum Verwalten der Mandanten.', ciHtml($state['email'] ?? '')); ?></li>
        </ul>
        <div class="install-note<?php echo empty($state['lockWritten']) ? ' is-error' : ''; ?>">
            <p><?php echo ciText('<strong>Wichtig:</strong> Löschen Sie den Ordner <code>install/</code> vom Server.') . ' ' . ( empty($state['lockWritten']) ? ciText('Die Sperrdatei konnte nicht angelegt werden – solange config.php fehlt, könnte jemand anderes den Installer erneut aufrufen.') : ciText('Der Installer ist gesperrt, der Ordner wird aber nicht mehr gebraucht.') ); ?></p>
        </div>
        <div class="install-buttons">
            <span></span>
            <a class="btn btn-blue" href="<?php echo ciHtml($state['backendUrl'] ?? '../admin/'); ?>"><?php echo ciText('Zur Anmeldung'); ?></a>
        </div>
<?php
}

// Bereits installiert
function ciViewLocked(): void
{
?>
        <h1><?php echo ciText('Bereits installiert'); ?></h1>
        <p><?php echo ciText('CUBE CMS ist auf diesem Server bereits eingerichtet. Der Installer ist gesperrt.'); ?></p>
        <p><?php echo ciText('Für eine Neuinstallation müssen <code>admin/include/config.php</code> und <code>install/install.lock</code> entfernt werden. Bestehende Tabellen in der Datenbank bleiben dabei erhalten und verhindern eine Installation mit demselben Präfix.'); ?></p>
        <div class="install-buttons">
            <span></span>
            <a class="btn btn-blue" href="../admin/"><?php echo ciText('Zur Anmeldung'); ?></a>
        </div>
<?php
}
