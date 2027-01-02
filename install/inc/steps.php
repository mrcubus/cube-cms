<?php

// Verarbeitung der Formulare der einzelnen Installer-Schritte.
// Gibt eine Liste von Fehlermeldungen zurück (leer = Schritt erfolgreich, weiter zum nächsten).

function ciHandleStep(string $step, array &$state): array
{
    return match($step) {
        'check'    => ciHandleCheck($state),
        'database' => ciHandleDatabase($state),
        'account'  => ciHandleAccount($state),
        'settings' => ciHandleSettings($state),
        'summary'  => ciHandleSummary($state),
        default    => [ciText('Unbekannter Schritt.')],
    };
}

// Schritt 1: Systemprüfung erneut ausführen; weiter nur ohne Fehler
function ciHandleCheck(array &$state): array
{
    if( ciChecksHaveErrors(ciSystemChecks(ciDetectFrontendUrl())) ) {
        return [ciText('Bitte zuerst die rot markierten Punkte beheben und die Prüfung wiederholen.')];
    }
    return [];
}

// Schritt 2: Datenbank
function ciHandleDatabase(array &$state): array
{
    $saved = $state['db'] ?? [];

    $db = [
        'host'     => ciPost('db_host'),
        'name'     => ciPost('db_name'),
        'user'     => ciPost('db_user'),
        'password' => ciPostRaw('db_password'),
        'prefix'   => ciPost('db_prefix'),
        'create'   => ciPost('db_create') === '1',
    ];

    // Leeres Passwortfeld = gespeichertes Passwort beibehalten (wird nie ins Formular zurückgeschrieben)
    if( $db['password'] === '' && ciPost('db_password_keep') === '1' && isset($saved['password']) ) {
        $db['password'] = $saved['password'];
    }

    // Eingaben für das Formular merken (auch bei Fehlern)
    $state['dbForm'] = $db;

    $errors = [];
    if( $db['host'] === '' ) {
        $errors[] = ciText('Bitte den Datenbank-Host angeben (meist „localhost“).');
    }
    if( !preg_match('/^[A-Za-z0-9_$\-]{1,64}$/', $db['name']) ) {
        $errors[] = ciText('Der Datenbankname darf nur Buchstaben, Ziffern, _, - und $ enthalten (max. 64 Zeichen).');
    }
    if( $db['user'] === '' ) {
        $errors[] = ciText('Bitte den Datenbank-Benutzer angeben.');
    }
    if( !preg_match('/^[A-Za-z0-9_]{0,20}$/', $db['prefix']) ) {
        $errors[] = ciText('Das Tabellenpräfix darf nur Buchstaben, Ziffern und _ enthalten (max. 20 Zeichen), z. B. „cube_“.');
    }
    if( !empty($errors) ) {
        return $errors;
    }

    // Verbindung testen
    try {
        if( $db['create'] )
        {
            $server = ciDbConnect($db['host'], $db['user'], $db['password'], null);
            if( ( $error = ciDbVersionError($server) ) !== null ) {
                return [$error];
            }

            $stmt = $server->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = :name');
            $stmt->execute([':name' => $db['name']]);
            $exists = (int)$stmt->fetchColumn() > 0;
            $server = null;

            // Datenbank gibt es schon -> ganz normal verbinden, nichts anlegen
            if( $exists ) {
                $db['create'] = false;
            }
        }

        if( !$db['create'] )
        {
            $pdo = ciDbConnect($db['host'], $db['user'], $db['password'], $db['name']);
            if( ( $error = ciDbVersionError($pdo) ) !== null ) {
                return [$error];
            }

            $existing = ciExistingTables($pdo, $db['prefix']);
            if( !empty($existing) ) {
                return [ciText('In der Datenbank gibt es bereits Tabellen des CMS mit dem Präfix „%1$s“ (z. B. %2$s). Bitte ein anderes Präfix oder eine leere Datenbank wählen.', $db['prefix'], $existing[0])];
            }

            // Rechte prüfen: Tabelle anlegen und wieder löschen
            $test = $db['prefix'] . 'install_test_' . bin2hex(random_bytes(3));
            $pdo->exec('CREATE TABLE `' . $test . '` (`id` int(11) NOT NULL, PRIMARY KEY (`id`)) ENGINE=InnoDB');
            $pdo->exec('DROP TABLE `' . $test . '`');
        }
    } catch (PDOException $e) {
        error_log('CUBE Installer (Datenbank): ' . $e->getMessage());
        return [ciDbErrorMessage($e)];
    }

    $state['db'] = $db;
    return [];
}

// Schritt 3: Superadmin und erster Mandant
function ciHandleAccount(array &$state): array
{
    $saved = $state['account'] ?? [];

    $account = [
        'firstname'         => ciPost('firstname'),
        'lastname'          => ciPost('lastname'),
        'email'             => mb_strtolower(ciPost('email'), 'UTF-8'),
        'passwordHash'      => $saved['passwordHash'] ?? null,
        'clientName'        => ciPost('client_name'),
        'clientDomain'      => mb_strtolower(ciPost('client_domain'), 'UTF-8'),
        'adminFirstname'    => ciPost('admin_firstname'),
        'adminLastname'     => ciPost('admin_lastname'),
        'adminEmail'        => mb_strtolower(ciPost('admin_email'), 'UTF-8'),
        'adminPasswordHash' => $saved['adminPasswordHash'] ?? null,
    ];

    $state['accountForm'] = $account;

    $errors = [];

    // Superadmin und Administrator des Mandanten: gleiche Regeln
    $people = [
        ''      => ['Superadmin', 'password', 'passwordHash'],
        'admin' => ['Administrator', 'admin_password', 'adminPasswordHash'],
    ];
    foreach( $people as $key => [$who, $passwordField, $hashKey] )
    {
        $first = $account[$key === '' ? 'firstname' : 'adminFirstname'];
        $last  = $account[$key === '' ? 'lastname' : 'adminLastname'];
        $email = $account[$key === '' ? 'email' : 'adminEmail'];

        if( $first === '' || $last === '' ) {
            $errors[] = ciText('%s: Bitte Vor- und Nachnamen angeben.', $who);
        } elseif( mb_strlen($first, 'UTF-8') > 200 || mb_strlen($last, 'UTF-8') > 200 ) {
            $errors[] = ciText('%s: Vor- und Nachname dürfen höchstens 200 Zeichen lang sein.', $who);
        }
        if( !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 200 ) {
            $errors[] = ciText('%s: Bitte eine gültige E-Mail-Adresse angeben. Sie dient zur Anmeldung.', $who);
        }

        // Passwort: leer lassen = bereits gespeichertes beibehalten
        $password = ciPostRaw($passwordField);
        $repeat   = ciPostRaw($passwordField . '_repeat');
        if( $password === '' && $repeat === '' && $account[$hashKey] !== null ) {
            // unverändert
        } elseif( ( $error = ciPasswordError($password, $repeat) ) !== null ) {
            $errors[] = $who . ': ' . $error;
        } else {
            $account[$hashKey] = password_hash($password, PASSWORD_DEFAULT);
        }
    }

    // Jede E-Mail-Adresse gibt es nur einmal (eindeutig in der Benutzertabelle)
    if( $account['email'] !== '' && $account['email'] === $account['adminEmail'] ) {
        $errors[] = ciText('Superadmin und Administrator brauchen verschiedene E-Mail-Adressen (zwei getrennte Konten).');
    }

    if( $account['clientName'] === '' || mb_strlen($account['clientName'], 'UTF-8') > 200 ) {
        $errors[] = ciText('Bitte einen Namen für den ersten Mandanten angeben (max. 200 Zeichen).');
    }
    if( $account['clientDomain'] !== '' && !preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9\-]{0,61}[a-z0-9])?)(\.[a-z0-9]([a-z0-9\-]{0,61}[a-z0-9])?)*$/', $account['clientDomain']) ) {
        $errors[] = ciText('Die Domain ist ungültig. Nur den Namen angeben, ohne http:// und ohne Pfad (z. B. „beispiel.de“).');
    }

    if( !empty($errors) ) {
        return $errors;
    }

    $state['account'] = $account;
    return [];
}

// Schritt 4: URLs, Pfade, Sprache, E-Mail
function ciHandleSettings(array &$state): array
{
    $saved = $state['settings'] ?? [];

    $set = [
        'frontendUrl'  => ciPost('frontend_url'),
        'frontendPath' => str_replace('\\', '/', ciPost('frontend_path')),
        'language'     => ciPost('language'),
        'timezone'     => ciPost('timezone'),
        'sslPath'      => str_replace('\\', '/', ciPost('ssl_path')),
        'mailHost'     => ciPost('mail_host'),
        'mailPort'     => ciPost('mail_port'),
        'mailSecure'   => ciPost('mail_secure'),
        'mailUser'     => ciPost('mail_user'),
        'mailPassword' => ciPostRaw('mail_password'),
        'mailFrom'     => ciPost('mail_from'),
        'mailFromName' => ciPost('mail_from_name'),
        'mapsKey'      => ciPost('maps_key'),
    ];

    if( $set['mailPassword'] === '' && ciPost('mail_password_keep') === '1' && isset($saved['mailPassword']) ) {
        $set['mailPassword'] = $saved['mailPassword'];
    }

    // Abschließende Schrägstriche ergänzen
    if( $set['frontendUrl'] !== '' ) {
        $set['frontendUrl'] = rtrim($set['frontendUrl'], '/') . '/';
    }
    if( $set['frontendPath'] !== '' ) {
        $set['frontendPath'] = rtrim($set['frontendPath'], '/') . '/';
    }

    $state['settingsForm'] = $set;

    $errors = [];

    $scheme = strtolower((string)parse_url($set['frontendUrl'], PHP_URL_SCHEME));
    if( !filter_var($set['frontendUrl'], FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true) || parse_url($set['frontendUrl'], PHP_URL_QUERY) !== null ) {
        $errors[] = ciText('Die Adresse der Website ist ungültig (z. B. „https://www.beispiel.de/“).');
    }

    if( !is_file($set['frontendPath'] . 'admin/include/ini.php') ) {
        $errors[] = ciText('Im angegebenen Hauptordner wurde das CMS nicht gefunden (admin/include/ini.php fehlt).');
    }

    if( !array_key_exists($set['language'], ciLanguages()) ) {
        $errors[] = ciText('Bitte eine Sprache auswählen.');
    }

    if( !in_array($set['timezone'], DateTimeZone::listIdentifiers(), true) ) {
        $errors[] = ciText('Bitte eine gültige Zeitzone auswählen.');
    }

    if( $set['sslPath'] !== '' && ( !is_file($set['sslPath']) || !ciOpensslWorks($set['sslPath']) ) ) {
        $errors[] = ciText('Mit der angegebenen openssl.cnf können keine Schlüssel erzeugt werden. Feld leer lassen, wenn unbekannt.');
    }

    // E-Mail nur prüfen, wenn ein SMTP-Server angegeben ist
    if( $set['mailHost'] !== '' )
    {
        if( !preg_match('/^[A-Za-z0-9.\-]{1,253}$/', $set['mailHost']) ) {
            $errors[] = ciText('Der SMTP-Server ist ungültig (nur der Hostname, z. B. „smtp.beispiel.de“).');
        }
        if( !ctype_digit($set['mailPort']) || (int)$set['mailPort'] < 1 || (int)$set['mailPort'] > 65535 ) {
            $errors[] = ciText('Bitte einen gültigen SMTP-Port angeben (meist 465 oder 587).');
        }
        if( !in_array($set['mailSecure'], ['ssl', 'tls'], true) ) {
            $errors[] = ciText('Bitte die Verschlüsselung für SMTP auswählen.');
        }
        if( !filter_var($set['mailFrom'], FILTER_VALIDATE_EMAIL) ) {
            $errors[] = ciText('Bitte eine gültige Absender-Adresse angeben.');
        }
    }
    else
    {
        // Ohne SMTP: Standardwerte, damit config.php vollständig ist
        $set['mailPort'] = '465';
        $set['mailSecure'] = 'ssl';
        $set['mailUser'] = '';
        $set['mailPassword'] = '';
        $set['mailFrom'] = '';
    }

    if( $set['mailFromName'] === '' ) {
        $set['mailFromName'] = 'CUBE CMS';
    }

    if( !preg_match('/^[A-Za-z0-9_\-]{0,100}$/', $set['mapsKey']) ) {
        $errors[] = ciText('Der Google-Maps-Schlüssel enthält ungültige Zeichen.');
    }

    if( !empty($errors) ) {
        return $errors;
    }

    $state['settings'] = $set;
    return [];
}

// Schritt 5: Installation ausführen
function ciHandleSummary(array &$state): array
{
    if( ( $_POST['action'] ?? null ) !== 'install' ) {
        return [ciText('Unbekannte Aktion.')];
    }

    // Alle vorherigen Schritte müssen abgeschlossen sein
    foreach( ['db', 'account', 'settings'] as $key ) {
        if( empty($state[$key]) ) {
            return [ciText('Es fehlen Angaben aus einem vorherigen Schritt.')];
        }
    }

    // Nicht doppelt installieren (z. B. zwei Tabs)
    if( ciIsLocked() ) {
        return [ciText('Das CMS ist bereits installiert.')];
    }

    $result = ciInstall($state);
    if( $result['error'] !== null ) {
        return [$result['error']];
    }

    // Abgeschlossen: Zugangsdaten aus der Session entfernen. Nur wenn config.php nicht geschrieben werden
    // konnte, bleibt ihr Inhalt für den Download erhalten.
    session_regenerate_id(true);
    $state = [
        'finished'      => true,
        'configWritten' => $result['configWritten'],
        'config'        => $result['configWritten'] ? '' : $result['config'],
        'backendUrl'    => $state['settings']['frontendUrl'] . 'admin/',
        'email'         => $state['account']['email'],
        'adminEmail'    => $state['account']['adminEmail'],
        'lockWritten'   => is_file(ciLockFile()),
        'reached'       => 0,
    ];

    return [];
}
