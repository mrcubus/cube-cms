<?php

/* Installation über einen echten Webserver prüfen: Assistent, Anmeldung, Adressen, gesperrte Ordner */

// Gehört nicht zu run.php, weil ein fertig entpacktes Paket unter Apache gebraucht wird. Läuft auf GitHub (.github/workflows/linux.yml).
// Aufruf: php install_web.php <Adresse mit /> <Ordner mit /> <Name der leeren oder fehlenden Datenbank>
// Zugang zur Datenbank wie in lib.php über CUBE_TEST_DB_HOST, CUBE_TEST_DB_USER und CUBE_TEST_DB_PASSWORD

if( PHP_SAPI !== 'cli' ) {
    http_response_code(403);
    exit;
}
if( $argc !== 4 || !is_file($argv[2] .'install/index.php') ) {
    echo "Aufruf: php install_web.php <Adresse mit /> <Ordner mit /> <Datenbank>\n";
    exit(1);
}
[, $url, $path, $database] = $argv;

$errors = 0;
$check = function(string $label, bool $success, string $info = '') use ( &$errors ): bool {
    $errors += $success ? 0 : 1;
    echo ( $success ? 'OK      ' : 'FEHLER  ' ) . $label . ( $success ? '' : "\n          ". mb_substr(trim(preg_replace('/\s+/', ' ', $info)), 0, 600) ) ."\n";
    return $success;
};

$browser = function() use ( $url ): Closure {
    $curl = curl_init();
    return function(string $address, ?array $post = null) use ( $curl, $url ): array {
        curl_reset($curl);
        curl_setopt_array($curl, [CURLOPT_URL => $url . $address, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 120, CURLOPT_USERAGENT => 'Mozilla/5.0 (X11; Linux x86_64) Chrome/140']);
        if( $post !== null ) {
            curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)]);
        }
        $html = (string)curl_exec($curl);
        return ['code' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE), 'location' => (string)curl_getinfo($curl, CURLINFO_REDIRECT_URL), 'html' => $html];
    };
};
$field = fn(string $html, string $name) => preg_match('/name="'. $name .'"[^>]* value="([^"]*)"/', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : '';
$message = fn(array $response) => $response['code'] .' '. strip_tags(preg_replace('~<(style|script|head)\b.*?</\1>~s', '', $response['html']));

/* 1. Assistent */

$request = $browser();
$check('Ohne Konfiguration führt die Verwaltung zum Installer', str_contains(( $response = $request('admin/') )['location'], '/install/'), $response['code'] .' '. $response['location']);

$password = 'Ab1!'. bin2hex(random_bytes(12));
$steps = [
    'check' => [],
    'database' => ['db_host' => getenv('CUBE_TEST_DB_HOST') ?: '127.0.0.1', 'db_name' => $database, 'db_user' => getenv('CUBE_TEST_DB_USER') ?: 'root', 'db_password' => getenv('CUBE_TEST_DB_PASSWORD') ?: '', 'db_prefix' => 'cube_', 'db_create' => '1'],
    'account' => ['firstname' => 'Super', 'lastname' => 'Test', 'email' => 'super@example.test', 'password' => $password, 'password_repeat' => $password, 'client_name' => 'Testmandant', 'client_domain' => '',
        'admin_firstname' => 'Admin', 'admin_lastname' => 'Test', 'admin_email' => 'admin@example.test', 'admin_password' => $password, 'admin_password_repeat' => $password],
    'settings' => ['frontend_url' => $url, 'frontend_path' => $path, 'language' => 'de-DE', 'timezone' => 'Europe/Berlin', 'ssl_path' => '', 'mail_host' => ''],
    'summary' => ['action' => 'install'],
];
foreach( $steps as $step => $values ) {
    $page = $request("install/?step=$step");
    $response = $request("install/?step=$step", ['token' => $field($page['html'], 'token')] + $values);
    if( !$check("Installer: Schritt $step", $response['code'] === 303, $message($response)) ) {
        exit(1);
    }
}
$check('Installer hat config.php geschrieben', is_file($path .'admin/include/config.php'));
$check('Installer ist danach gesperrt', !str_contains($browser()('install/')['html'], 'name="token"'));

/* 2. Anmeldung und Seiten */

$areas = [
    'admin@example.test' => ['dashboard', 'content', 'media', 'template', 'rule', 'user', 'settings', 'settingsContent', 'settingsMedia', 'settingsTemplate', 'settingsRule', 'group', 'role', 'workflow', 'approval', 'apis', 'profile'],
    'super@example.test' => ['settings', 'client', 'superadmin', 'security', 'profile'],
];
foreach( $areas as $email => $list ) {
    $request = $browser();
    $page = $request('admin/');
    $response = $request('admin/', ['submitForm' => 1, 'loginToken' => $field($page['html'], 'loginToken'), 'email' => $email, 'password' => $password]);
    $check("Anmeldung $email", $response['code'] === 302, $message($response));
    foreach( $list as $area ) {
        $response = $request("admin/$area/");
        $check("Seite admin/$area/ ($email)", $response['code'] === 200 && str_contains($response['html'], '</html>') && !preg_match('/(Warning|Notice|Deprecated|Fatal error)<\/b>:/', $response['html']), $message($response) .' '. $response['location']);
    }
}

/* 3. Was erreichbar ist und was nicht */

$request = $browser();
foreach( ['admin/css/style.css', 'admin/js/cb/start.js'] as $file ) {
    $check("$file wird ausgeliefert", $request($file)['code'] === 200);
}
$response = $request('index.php?client=1&id=1');
$check('Website antwortet ohne Beitrag mit 404', $response['code'] === 404, $message($response));

file_put_contents($path .'media/probe.php', '<?php echo "ausgef". "uehrt";');
file_put_contents($path .'media/probe.txt', 'Text');
file_put_contents($path .'templates/probe.cube', 'geheim');
file_put_contents($path .'cache/probe.txt', 'geheim');
file_put_contents($path .'rules/probe.txt', 'geheim');
$check('Hochgeladener Text ist abrufbar', $request('media/probe.txt')['html'] === 'Text');
foreach( ['media/probe.php', 'templates/probe.cube', 'templates/', 'cache/probe.txt', 'rules/probe.txt', 'install/sql/schema.sql', 'install/inc/functions.php', 'admin/migrations/001_user_email_unique.sql', 'admin/src/autoload.php', 'admin/api/v2/vendor/autoload.php', '.htaccess'] as $file ) {
    $response = $request($file);
    $check("$file ist gesperrt", in_array($response['code'], [403, 404]), $message($response));
}
foreach( ['media/probe.php', 'media/probe.txt', 'templates/probe.cube', 'cache/probe.txt', 'rules/probe.txt'] as $file ) {
    unlink($path . $file);
}
$response = $request('admin/api/v2/post.php?cid=1');
$check('API verlangt ein Token', $response['code'] === 401, $message($response));

echo $errors ? "== $errors Fehler\n" : "== bestanden\n";
exit($errors ? 1 : 0);
