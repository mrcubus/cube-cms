<?php

/* Einstellungen eines Containers, die Beiträge und API brauchen */

// Seite und Masken des Containers selbst lesen ihn mit Container\ContainerRepository.
//
// Rückgabe: null, wenn es den Container beim Mandanten nicht gibt oder die Abfrage scheitert
function cbContentContainerRead(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    int $id             # Container-ID
): ?array
{
    // Gelöschte Workflows und Templates gelten nicht mehr als Vorgabe
    $sql = "SELECT
    cc.`id`,
    cc.`type`,
    cc.`name`,
    cc.`deleted`,
    cc.`itemsPerPage`,
    cc.`sort`,
    cc.`order`,
    cc.`trash`,
    cc.`export`,
    cc.`cachedrop`,
    cc.`checkout`,
    cc.`versionControl`,
    cc.`versionControlDefault`,
    cc.`maxVersions`,
    wf.`id` AS `defaultWorkflow`,
    IF(t.`deleted` = 1, NULL, cc.`defaultTemplate`) AS `defaultTemplate`

FROM `". C_TABLEPREFIX ."content_container` AS cc

LEFT JOIN `". C_TABLEPREFIX ."workflow` AS wf ON
    wf.`id` = cc.`defaultWorkflow` AND
    wf.`deleted` IS NULL

LEFT JOIN `". C_TABLEPREFIX ."template` AS t ON
    t.`id` = cc.`defaultTemplate` AND
    t.`clientId` = cc.`clientId`

WHERE cc.`id` = :id AND cc.`clientId` = :clientId";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':id' => $id, ':clientId' => $permission['clientId']]);
        $container = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log('PDO error cbContentContainerRead #01: '. $e->getMessage());
        return null;
    }

    if( !$container ) {
        return null;
    }

    // Liegt der Container im Papierkorb? Das prüft der Aufrufer, Absätze bleiben dann speicherbar.
    $container['deleted'] = $container['deleted'] == 1 ? 1 : 0;

    // Auschecken erforderlich?
    $container['checkout'] = $container['checkout'] == 1 ? 1 : null;

    // Erlaubte Formate als Array (SET-Spalte, z. B. "json,csv")
    $container['export'] = empty($container['export']) ? [] : explode(',', $container['export']);

    return $container;
}

?>