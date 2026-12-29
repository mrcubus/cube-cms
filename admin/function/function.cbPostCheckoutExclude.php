<?php

include_once C_BACKEND_PATH .'function/function.cbContentContainerContent.php';
include_once C_BACKEND_PATH .'function/function.cbPostCheckoutValidate.php';
include_once C_BACKEND_PATH .'function/function.cbPostChanges.php';

/* Einzelne Änderungen einer Arbeitskopie weglassen */

// Setzt die abgewählten Felder auf den veröffentlichten Stand zurück und validiert die Mischung erneut.
// Gespeichert wird nichts, das übernimmt der Aufrufer.
//
// Rückgabe: [
//   'data'   => Arbeitskopie als JSON (wie post_checkout.data) oder null (nichts abgewählt),
//   'result' => Ergebnis von cbPostCheckoutValidate(),
//   'reset'  => IDs der abgewählten Felder, die tatsächlich geändert waren,
//   'errors' => Fehlermeldungen zur Auswahl
// ]
function cbPostCheckoutExclude(
    array $lang,
    PDO $pdo,
    array $permission,
    array $param,
    array $checkout,
    array $live,             # Felder des veröffentlichten Beitrags (Modus „view“)
    array $excluded,         # IDs der abgewählten Felder
    array $allStructure,
    array $allFields,
    array $container,
    ?string $approvedStatus = null
): array
{
    $postId = (int)$checkout['postId'];

    $validate = function( array $checkoutData ) use ( $lang, $pdo, $permission, $param, $allStructure, $allFields, $container, $approvedStatus ): array {
        return cbPostCheckoutValidate( $lang, $pdo, $permission, $param, $checkoutData, $allStructure['edit'], $allStructure['all'], $allFields, $container, $approvedStatus );
    };

    $compare = function( array $result ) use ( $lang, $pdo, $permission, $live, $allFields, $allStructure, $postId ): array {
        return array_keys( cbPostChanges( $lang, $pdo, $permission, $live, $result['data'][$postId] ?? [], $allFields['view'], $allStructure['view'] ?? null ) );
    };

    $return = ['data' => null, 'result' => $validate($checkout), 'reset' => [], 'errors' => []];
    $excluded = array_intersect( array_map('intval', $excluded), array_keys($allFields['edit']) );

    if( empty($excluded) ) {
        return $return;
    }

    $changed = $compare($return['result']);
    $return['reset'] = array_values(array_intersect($changed, $excluded));

    // Mindestens eine Änderung muss übrig bleiben
    if( !empty($changed) && count($return['reset']) == count($changed) ) {
        $return['errors'][] = $lang['checkout']['error']['noneSelected'];
        return $return;
    }

    $data = json_decode((string)$checkout['data'], true);

    // Ohne den veröffentlichten Stand lässt sich nichts zurücksetzen
    try {
        $values = cbPostChangesFormValues( $pdo, $permission, cbContentContainerContent($lang, $pdo, $permission, $postId, 'edit'), $allFields['edit'] );
    } catch( PDOException $e ) {
        error_log('PDO error cbPostCheckoutExclude: '. $e->getMessage());
        $return['errors'][] = $lang['checkout']['error']['checkin'];
        return $return;
    }

    foreach( $excluded as $fieldId )
    {
        unset($data[$postId][$fieldId]);

        if( isset($values[$fieldId]) ) {
            $data[$postId][$fieldId] = $values[$fieldId];
        }
    }

    $return['data'] = json_encode($data, JSON_UNESCAPED_UNICODE);
    $return['result'] = $validate( array_merge($checkout, ['data' => $return['data']]) );

    // Felder, die sich nicht zurücksetzen lassen (z. B. weil eine Regel den Wert setzt)
    foreach( array_intersect($return['reset'], $compare($return['result'])) as $fieldId ) {
        $return['errors'][] = sprintf( $lang['checkout']['error']['notExcludable'], $allFields['view'][$fieldId]['label'] );
    }

    // Die Mischung aus neuen und veröffentlichten Werten ist nicht gültig
    if( !empty($return['result']['error']) ) {
        $return['errors'][] = $lang['checkout']['error']['selection'];
        $return['errors'] = array_merge( $return['errors'], array_values($return['result']['error']) );
    }

    return $return;
}

?>