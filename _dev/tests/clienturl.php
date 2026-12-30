<?php

/* Adresse der Website eines Mandanten: ClientUrl und cbClientUrl() in Templates, auch in gecachten Teilen und bei einer Störung */

include __DIR__ .'/websitesetup.php';
require_once T_ROOT .'admin/src/autoload.php';

use Cube\Client\ClientUrl;

/* 1. Zusammensetzen */

$local = 'http://localhost/dev/';
$live = 'https://www.haupt.test/';
foreach( [
    'ohne Domain'                             => [['', '', ''], $live, $live],
    'ohne Domain zählen Protokoll und Port nicht' => [['http', '', '8080'], $live, $live],
    'Protokoll aus der Installation'          => [['', 'kunde.test', ''], $live, 'https://kunde.test/'],
    'alle Angaben'                            => [['http', 'kunde.test', '8080'], $live, 'http://kunde.test:8080/'],
    'üblicher Port entfällt, https'           => [['https', 'kunde.test', '443'], $live, 'https://kunde.test/'],
    'üblicher Port entfällt, http'            => [['http', 'kunde.test', '80'], $live, 'http://kunde.test/'],
    'gleiche Domain: Unterordner bleibt'      => [['', 'localhost', ''], $local, $local],
    'gleiche Domain, Port der Installation'   => [['', 'localhost', ''], 'http://localhost:8080/dev/', 'http://localhost:8080/dev/'],
    'gleiche Domain, anderes Protokoll'       => [['https', 'localhost', ''], $local, 'https://localhost/'],
    'gleiche Domain, anderer Port'            => [['', 'localhost', '81'], $local, 'http://localhost:81/'],
    'Umlaute'                                 => [['https', 'müller.test', ''], $live, 'https://xn--mller-kva.test/'],
    'ungültige Domain'                        => [['https', 'https://kunde.test', ''], $live, $live],
    'ungültiges Protokoll'                    => [['https://', 'kunde.test', ''], $live, $live],
    'ungültiger Port'                         => [['https', 'kunde.test', 'x'], $live, $live],
] as $name => [$values, $default, $expected] ) {
    $url = ClientUrl::build(...[...$values, $default]);
    tCheck("Adresse: $name", $url === $expected, $url);
}

foreach( ['kunde.test/', 'kunde.test:80', '-kunde.test', 'kunde..test', 'kun de.test', "kunde.test\n", '"><b>', '.', str_repeat('a', 64) .'.test'] as $domain ) {
    tCheck('Ungültige Domain: '. json_encode($domain), ClientUrl::host($domain) === null);
}
foreach( ['0', '080', '65536', '-1', '1.5', "80\n"] as $port ) {
    tCheck('Ungültiger Port: '. json_encode($port), !ClientUrl::isPort($port));
}

/* 2. In Templates */

tInsert($pdo, 'content_container', ['id' => 1, 'clientId' => 1, 'type' => 'content', 'name' => 'Seite']);
tInsert($pdo, 'template_container', ['id' => 1, 'clientId' => 1, 'name' => 'Vorlagen', 'caching' => 'enabled']);
$post(1, 'Eins');
$template(10, 'teil', '[<?php echo cbClientUrl(); ?>]');
$template(11, 'seite', '<?php echo cbClientUrl(); cbTemplate(["template" => "teil"]); ?>');
$template(12, 'cache', '<?php echo cbClientUrl(); ?>', ['cachetime' => 10]);

$default = 'http://haupt.test/dev/';
$config = $site .'admin/include/config.php';
file_put_contents($config, str_replace("define('C_FRONTEND_URL', '')", "define('C_FRONTEND_URL', '$default')", file_get_contents($config)));

$server = tServer($site);
$get = fn(string $name) => (string)file_get_contents("{$server}index.php?client=1&id=1&template=$name");

tCheck('Template: ohne Domain C_FRONTEND_URL', $get('seite') === "{$default}[{$default}]", [$default, $get('seite')]);
$pdo->exec("UPDATE `cube_client` SET `protocol` = 'https', `domain` = 'kunde.test', `port` = '8443' WHERE `id` = 1");
$pdo->exec("UPDATE `cube_client` SET `domain` = 'fremd.test' WHERE `id` = 2");
tCheck('Template: Adresse des eigenen Mandanten, auch in Teilen', $get('seite') === 'https://kunde.test:8443/[https://kunde.test:8443/]', $get('seite'));

$pdo->exec('RENAME TABLE `cube_client` TO `cube_weg`');
tCheck('Störung: C_FRONTEND_URL', $get('cache') === $default, $get('cache'));
$pdo->exec('RENAME TABLE `cube_weg` TO `cube_client`');
tCheck('Störung: nicht gecacht', $get('cache') === 'https://kunde.test:8443/', $get('cache'));

$log = tLog('/PDO error cbClientUrl/');
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', $log));

tDone();
