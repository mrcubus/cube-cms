<?php

include_once(__DIR__ .'/function.cbContentContainerFields.php');
include_once(__DIR__ .'/function.cbContentContainerRead.php');
include_once(__DIR__ .'/function.cbContentContainerStructure.php');
include_once(__DIR__ .'/function.cbTransaction.php');

/* Container von Absätzen zum Prüfen und Speichern auslesen */

// Wirft bei jedem Fehler. Mit unvollständigen Angaben gingen Absätze oder ihre Inhalte verloren, obwohl das Speichern
// gelungen aussieht.
//
// Rückgabe: ['container' => cbContentContainerRead(), 'fields' => cbContentContainerFields(),
//            'structure' => cbContentContainerStructure(), 'zone' => 'content' oder 'media']
function cbContentContainerEmbed(
    array $lang,             # Sprachdatei
    PDO $pdo,                # DB-Verbindung
    array $permission,       # Zugriffsrechte
    int|string $containerId  # Container der Absätze
): array
{
    $container = cbContentContainerRead($pdo, $permission, (int)$containerId);
    $fields = cbContentContainerFields($pdo, $permission, (int)$containerId);
    $structure = cbContentContainerStructure($lang, $pdo, $permission, (int)$containerId, $fields);

    if( !$container || isset($fields['failed']) || isset($structure['failed']) ) {
        throw new cbSaveException("cbContentContainerEmbed: Container $containerId nicht lesbar");
    }

    return [
        'container' => $container,
        'fields' => $fields,
        'structure' => $structure,
        'zone' => $container['type'] == 'content' ? 'content' : 'media'
    ];
}

?>