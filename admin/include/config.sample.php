<?php

// Vorlage für die Konfiguration des CMS
//
// Der Installer (/install/) erzeugt daraus admin/include/config.php: Er ersetzt jeden Platzhalter
// (Name in doppelten geschweiften Klammern, samt Hochkommata) durch den eingegebenen bzw. erkannten
// Wert als PHP-Literal.
// Für eine Installation von Hand: Datei nach config.php kopieren und alle Platzhalter ersetzen.
// Alle Pfade und URLs enden mit /.

// true = Entwicklung, false = Produktion
define('C_DEBUG', in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1'], true));

// Datenbank
define('C_DBNAME', '{{DB_NAME}}');
define('C_DBUSER', '{{DB_USER}}');
define('C_DBPASSWORD', '{{DB_PASSWORD}}');
define('C_DBHOST', '{{DB_HOST}}');

// Zeichensatz (bisher ungenutzt, die Verbindung verwendet utf8mb4)
define('C_DBCHARSET', 'utf8');

// Tabellen-Präfix
define('C_TABLEPREFIX', '{{TABLE_PREFIX}}');

// Standard-Sprache
define('C_DEFAULTLANG', '{{DEFAULT_LANG}}');

// Backend
define('C_BACKEND_PATH', '{{BACKEND_PATH}}');
define('C_BACKEND_URL', '{{BACKEND_URL}}');

// Frontend
define('C_FRONTEND_PATH', '{{FRONTEND_PATH}}');
define('C_FRONTEND_URL', '{{FRONTEND_URL}}');

// Cache
define('C_CACHE_PATH', '{{CACHE_PATH}}');

// Medien
define('C_MEDIA_PATH', '{{MEDIA_PATH}}');
define('C_MEDIA_URL', '{{MEDIA_URL}}');

// Plugins
define('C_PLUGIN_PATH', '{{PLUGIN_PATH}}');

// Regeln und Templates
define('C_RULE_PATH', '{{RULE_PATH}}');
define('C_TEMPLATE_PATH', '{{TEMPLATE_PATH}}');

// Pfad zur openssl.cnf (unter Windows/XAMPP nötig, z. B. C:/xampp/apache/conf/openssl.cnf; sonst leer)
define('C_SSL_PATH', '{{SSL_PATH}}');

// API: Zielgruppe und Aussteller der Tokens (zufällig erzeugt, pro Installation verschieden)
define('C_API_AUD', '{{API_AUD}}');
define('C_API_ISS', '{{API_ISS}}');

// Wie lange ein neu erzeugter Private Key zum Download bereitsteht (Sekunden)
define('C_API_PRIVATE_KEY_TTL', 900);

// Brute-Force-Schutz Login: Sperre pro Account (E-Mail-Adresse) und IP-Adresse
define('C_LOGIN_MAX_ATTEMPTS_ACCOUNT', 5);
define('C_LOGIN_LOCK_MINUTES_ACCOUNT', 15);

// Brute-Force-Schutz Login: Sperre pro Account, über alle IP-Adressen hinweg
define('C_LOGIN_MAX_ATTEMPTS_ACCOUNT_TOTAL', 50);
define('C_LOGIN_LOCK_MINUTES_ACCOUNT_TOTAL', 15);

// Brute-Force-Schutz Login: Sperre pro IP, über alle Accounts hinweg
define('C_LOGIN_MAX_ATTEMPTS_IP', 30);
define('C_LOGIN_LOCK_MINUTES_IP', 15);

// E-Mail-Versand per SMTP (PHPMailer in include/phpmailer/)
// C_MAIL_SECURE: 'tls' (STARTTLS, meist Port 587) oder 'ssl' (meist Port 465)
// Solange C_MAIL_HOST leer ist, werden keine E-Mails verschickt (Eintrag im Error-Log).
define('C_MAIL_HOST', '{{MAIL_HOST}}');
define('C_MAIL_PORT', '{{MAIL_PORT}}');
define('C_MAIL_SECURE', '{{MAIL_SECURE}}');
define('C_MAIL_USER', '{{MAIL_USER}}');
define('C_MAIL_PASSWORD', '{{MAIL_PASSWORD}}');
define('C_MAIL_FROM', '{{MAIL_FROM}}');
define('C_MAIL_FROM_NAME', '{{MAIL_FROM_NAME}}');

// Mail-Log für die lokale Entwicklung: Ist ein Dateipfad gesetzt, werden E-Mails NICHT verschickt,
// sondern an diese Datei angehängt (enthält Links mit Token – Datei außerhalb des Webroots ablegen).
// Auf dem Server leer lassen.
define('C_MAIL_LOG', '');

// Gültigkeit des Links zum Setzen eines neuen Passworts und zum Bestätigen einer neuen
// E-Mail-Adresse (Stunden)
define('C_PASSWORD_TOKEN_HOURS', 24);

// Gültigkeit des Einladungslinks für neue Benutzer (Stunden)
define('C_INVITE_TOKEN_HOURS', 168);

// Zeitzone
date_default_timezone_set('{{TIMEZONE}}');

// Zufällige Werte, pro Installation verschieden (vom Installer erzeugt).
// C_SALT schützt die Schlüssel und Notfall-Codes der Zwei-Faktor-Anmeldung. Nach einer Änderung (oder einem Umzug ohne diese
// Datei) müssen alle Benutzer die Zwei-Faktor-Anmeldung zurücksetzen lassen und neu einrichten.
// C_SALT2 fließt in die Dateinamen des Caches ein, C_MEDIA_SALT in die Namen hochgeladener Dateien.
define('C_SALT', '{{SALT}}');
define('C_SALT2', '{{SALT2}}');
define('C_MEDIA_SALT', '{{MEDIA_SALT}}');

// Google Maps API Key (optional)
define('C_GOOGLEMAPSAPIKEY', '{{GOOGLEMAPS_API_KEY}}');

// Array mit Parametern, die in den Cache-Key einfließen sollen. Damit kann man z.B. die Sortierung
// oder Filterung in den Cache einbeziehen. Die Parameter müssen in der URL übergeben werden,
// z.B. ?page=2&sort=name&filter=active. Die Parameter werden in der Klasse Cube\Cache\CacheKey
// berücksichtigt. Keys die nicht in diesem Array stehen, werden ignoriert. Damit wird Cache-Flooding verhindert.
define('C_CACHE_PARAMS', [
    'page',
    'sort',
    'filter',
    'search',
    'category' // hier kannst du beliebig weitere GET-Parameter hinzufügen
]);
