<?php

include_once C_BACKEND_PATH .'function/function.cbValidatePost.php';
include_once C_BACKEND_PATH .'function/function.cbValidateField.php';
include_once C_BACKEND_PATH .'function/function.cbCleanString.php';

/* Gespeicherte Arbeitskopie erneut validieren */

// Die Arbeitskopie enthält die abgeschickten Formulardaten (POST 'content') als JSON. Vor dem Anzeigen,
// Einchecken und Übernehmen werden sie wie ein abgeschicktes Formular validiert, damit Änderungen an
// Feldern, Regeln oder Relationen seit dem Auschecken berücksichtigt werden. Dateien werden nicht
// gespeichert (Upload-Felder behalten ihren bisherigen Inhalt).
//
// $approvedStatus: Status, der im Freigabe-Prozess bestätigt wurde (gilt unabhängig vom Workflow
//                  der übernehmenden Person), sonst null
//
// Verknüpfungen richten sich nach den Rechten der Person, die ausgecheckt hat. Sonst fielen beim Freigeben Beiträge weg, die
// nur sie sehen darf, und eingeschleuste kämen durch. Ist ihr Zugang nicht mehr aktiv, zählen die eigenen Rechte.
//
// Rückgabe: Ergebnis von cbValidatePost() (['data' => ..., 'error' => ..., 'files' => ...])
function cbPostCheckoutValidate(
    array $lang,
    PDO $pdo,
    array $permission,
    array $param,
    array $checkout,
    array $structure,
    array $structureAll,
    array $fields,
    array $container,
    ?string $approvedStatus = null
): array
{
    $postArray = json_decode( (string)$checkout['data'], true );

    if( !is_array($postArray) ) {
        $postArray = [];
    }

    $paramCheckout = $param;
    $paramCheckout['action'] = 'edit';
    $paramCheckout['id'] = (int)$checkout['postId'];

    if( !is_null($approvedStatus) ) {
        $paramCheckout['approvedStatus'] = $approvedStatus;
    }

    $author = cbPostCheckoutPermission($pdo, $permission, (int)( $checkout['checkedOutBy'] ?? 0 ));

    if( $author ) {
        $permission['linkPermission'] = $author;
    }

    $urlArray = [];
    $uniqueArray = [];

    return cbValidatePost(
        $lang,
        $pdo,
        $permission,
        $paramCheckout,
        $postArray,
        [],
        $structure,
        $structureAll,
        $fields,
        $container,
        $urlArray,
        $uniqueArray
    );
}

/* Rechte der Person, die ausgecheckt hat */

// null = man selbst, unbekannt oder nicht mehr aktiv
function cbPostCheckoutPermission(
    PDO $pdo,
    array $permission,
    int $ugcId
): ?array
{
    if( $ugcId === 0 || $ugcId === (int)$permission['ugcId'] ) {
        return null;
    }

    try {
        $stmt = $pdo->prepare("SELECT `type`, `userId`, `groupId` FROM `". C_TABLEPREFIX ."user_group_client` WHERE `id` = :ugcId AND `clientId` = :clientId");
        $stmt->execute([':ugcId' => $ugcId, ':clientId' => $permission['clientId']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log('PDO error cbPostCheckoutPermission #01: ' . $e->getMessage());
        return null;
    }

    if( !$row ) {
        return null;
    }

    include_once C_BACKEND_PATH .'function/function.cbPermission.php';

    return cbPermission($pdo, $row['type'], 'api', $ugcId, $row['userId'], $row['groupId'], $permission['clientId']) ?: null;
}

?>
