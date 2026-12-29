<?php

/* Tastenkürzel: Esc verlässt Formulare, E bearbeitet, N legt neu an, Strg+S speichert */

// Geprüft werden die Angaben für js/cb/shortcut.js, den Tastendruck selbst prüft clicksettings.php

include __DIR__ .'/lib.php';
include __DIR__ .'/site_setup.php';

// Superadmins und Mandanten verwaltet nur ein Superadmin
$super = $browser($url);
tCheck('Anmeldung als Superadmin', $signIn($super, 'super@example.test')['code'] === 302);
$other = tInsert($pdo, 'user', ['verified' => 1, 'email' => 'zweiter@example.test', 'password' => '', 'firstname' => 'Zweiter', 'lastname' => 'Super', 'language' => 1, 'dateFormat' => 'd.m.Y', 'timeFormat' => '24h', 'version' => 1]);

$areas = [
    'superadmin' => [$super, tInsert($pdo, 'user_group_client', ['userId' => $other, 'type' => 'superadmin', 'status' => 'active', 'valid' => 'permanent', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId])],
    'client'     => [$super, (int)$clientId],
    'role'       => [$request, tInsert($pdo, 'role', ['clientId' => $clientId, 'name' => 'Rolle', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId])],
    'group'      => [$request, tInsert($pdo, 'group', ['clientId' => $clientId, 'name' => 'Gruppe', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId])],
    'settingsContent' => [$request, 1],
    'settingsMedia' => [$request, tInsert($pdo, 'content_container', ['clientId' => $clientId, 'type' => 'media', 'name' => 'Ordner', 'itemsPerPage' => 25, 'sort' => 'title', 'visibility' => 'visible', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId])],
    'settingsRule' => [$request, tInsert($pdo, 'rule_container', ['clientId' => $clientId, 'name' => 'Ordner', 'itemsPerPage' => 25, 'sort' => 'name', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId])],
    'settingsTemplate' => [$request, tInsert($pdo, 'template_container', ['clientId' => $clientId, 'name' => 'Ordner', 'depth' => 1, 'itemsPerPage' => 25, 'sort' => 'label', 'visibility' => 'visible', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId])],
    'workflow'   => [$request, $workflow],
    'approval'   => [$request, $process],
    'apis'       => [$request, tInsert($pdo, 'api', ['clientId' => $clientId, 'name' => 'Zugang', 'issuer' => 'Testschluessel1234567890AB', 'status' => 'active', 'valid' => 'permanent', 'created' => '2026-01-01 10:00:00', 'createdBy' => $ugcId])],
];

foreach( $areas as $area => [$browse, $id] )
{
    // Kürzel einer Seite: Taste => Ziel ohne Adresse des Bereichs
    $keys = function(string $query, ?array $post = null) use ( $browse, $area, $url ): array {
        $response = $browse("$area/$query", $post);
        $found = [];
        preg_match_all('~data-cb="shortcut" data-cb-options="([^"]+)"~', $response['html'], $m);
        foreach( $m[1] as $json )
        {
            $options = json_decode(html_entity_decode($json), true);

            if( isset($options['save']) ) {
                $found['strg+s'] = str_contains($response['html'], 'id="'. $options['save'] .'"');
            } else {
                $found[$options['key']] = str_replace("{$url}admin/$area/", '', $options['url'] ?? $options['form']);
            }
        }
        return $response['code'] === 200 ? $found : [$response['code'] .' '. $response['location']];
    };

    tCheck("$area: Übersicht", ( $found = $keys('') ) === ['n' => '?action=new'], $found);
    tCheck("$area: Neu", ( $found = $keys('?action=new') ) === ['escape' => '', 'strg+s' => true], $found);
    tCheck("$area: Lesen", ( $found = $keys("?id=$id") ) === ['e' => "?action=edit&id=$id"], $found);
    tCheck("$area: Bearbeiten", ( $found = $keys("?action=edit&id=$id") ) === ['escape' => "?id=$id", 'strg+s' => true], $found);
}

$log = tLog();
tCheck('Keine PHP-Meldungen', !$log, implode(' | ', array_slice($log, 0, 5)));
tDone();
