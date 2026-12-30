<?php

include_once(__DIR__ .'/function.cbContentContainerFieldIds.php');
include_once(__DIR__ .'/function.cbPasswordInput.php');
include_once(__DIR__ .'/function.cbValidateField.php');
include_once(__DIR__ .'/function.cbValidatePostRules.php');

/* Inhalt vor dem Speichern validieren */

// Prüft alle Felder eines Beitrags oder Absatzes. Vorher laufen die zugewiesenen Regeln (cbValidatePostRules), den
// einzelnen Wert prüft cbValidateField(). Die Ergebnisse vergleicht _dev/tests/validatepost.php mit validatepost.txt.
//
// Rückgabe: [
//   'data'  => [Post-ID => [Feld-ID => ['type', 'fieldname', 'content', bei Fehlern 'error', 'errorCode', 'errorMsg', ...]]],
//   'files' => Dateien des letzten Upload- oder Absatz-Feldes,
//   'error' => [sha1('Post-ID-Feld-ID') => Meldung], leer = alles in Ordnung
// ]
function cbValidatePost(
    array $lang,          # Sprachdatei
    PDO $pdo,             # DB-Verbindung
    array $permission,    # Zugriffsrechte
    array $paramArray,    # URL-Parameter
    array $postArray,     # POST-Array
    mixed $filesArray,    # FILES-Array
    array $structure,     # Struktur des Containers
    array $structureAll,  # Gesamte Struktur des Containers (inkl. ausgeblendeter Felder)
    array $allFields,     # Felder des Containers
    array $container,     # Einstellungen des Containers
    &$urlArray,           # Array mit Werten für URLs
    &$uniqueArray         # Array mit eindeutigen Werten für ein Feld
): array
{
    // Bei neuen Beiträgen ein zufälliger Text, der mit "new" beginnt, sonst die ID
    $postId = key($postArray) ?? key($filesArray['name'] ?? []) ?? 'DUMMY';

    // Bearbeitbare Felder und davon die IDs derer, die in der Struktur vorkommen
    $fields = $allFields['edit'];
    $fieldIds = cbContentContainerFieldIds($structure);

    $passwords = cbValidatePostPasswords($pdo, $permission, $fields, $fieldIds, $postId, $postArray);
    $rules = cbValidatePostRules($pdo, $permission, $container, $postId, $postArray, $allFields['all'], $fields, $fieldIds, cbContentContainerFieldIds($structureAll), array_keys(array_filter($passwords, fn($password) => $password['keep'])));

    $data = [];
    $files = [];
    $error = [];

    foreach( $fieldIds as $fieldId )
    {
        $field = $fields[$fieldId] ?? null;

        if( is_null($field) ) {
            continue;
        }

        $isEmbed = $field['type'] == 'relation' && $field['mode'] == 'embed';

        // Dateien
        if( $isEmbed || $field['type'] == 'upload' ) {
            $files = cbValidatePostFiles($filesArray, $postId, $fieldId, !$isEmbed);
        }

        // Nur lesbare Felder müssen nicht geprüft werden, außer eine Regel hat sie geändert
        if( !is_null($field['readonly']) && !isset($rules['fields'][$fieldId]) ) {
            continue;
        }

        $result = ['type' => $field['type'], 'fieldname' => $field['fieldname']];

        // Absätze: Werden Aktionen vererbt?
        if( $isEmbed ) {
            $result += ['inherit' => $field['inherit'], 'mode' => 'embed'];
        }

        if( isset($passwords[$fieldId]) )
        {
            // Angaben für das Formular
            $result['password'] = $passwords[$fieldId]['form'];

            // Unverändert: nicht erneut prüfen, die Vorgaben können sich seitdem geändert haben
            if( $passwords[$fieldId]['keep'] ) {
                $data[$postId][$fieldId] = $result + ['content' => $passwords[$fieldId]['content']];
                continue;
            }
        }

        $result += cbValidateField(
            $lang,                                                               # Sprachdatei
            $pdo,                                                                # DB-Verbindung
            $permission,                                                         # Zugriffsrechte
            $paramArray,                                                         # URL-Parameter
            ['ruleTargets' => $rules['targets'][$fieldId] ?? []] + $field,       # Feld
            $postArray[$postId][$fieldId] ?? null,                               # Wert
            $isEmbed || $field['type'] == 'upload' ? $files : null,              # FILES-Array
            $container,                                                          # Einstellungen des Containers
            $postId,                                                             # Post-ID
            $urlArray,                                                           # Array mit Werten für URLs
            $uniqueArray                                                         # Array mit eindeutigen Werten für ein Feld
        );

        $data[$postId][$fieldId] = $result;

        // Werte merken: Sie dürfen in anderen Absätzen des Formulars nicht noch einmal vorkommen
        if( isset($result['url']) ) {
            $urlArray[$postId] = $result['content'];
        }

        if( in_array($field['type'], ['coordinates', 'date', 'float', 'integer', 'text', 'upload']) ) {
            $uniqueArray[$fieldId][$postId] = $result['content'];
        }

        // Ein Feld mit Absätzen liefert die Meldungen aller seiner Felder
        if( $result['error'] ?? false ) {
            $error += is_array($result['errorMsg']) ? $result['errorMsg'] : [sha1($postId .'-'. $fieldId) => $result['errorMsg']];
        }
    }

    return [
        'data'  => $data,
        'files' => $files,
        'error' => $error
    ];
}



// Passwörter: Das Formular zeigt sie nicht an und schickt ['new' => Eingabe, 'delete' => Häkchen].
// Danach steht im POST-Array der Wert, der gelten soll. Rückgabe: [Feld-ID => cbPasswordInput()]
function cbValidatePostPasswords(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    array $fields,      # Bearbeitbare Felder
    array $fieldIds,    # Felder der Struktur
    mixed $postId,      # Post-ID
    array &$postArray   # POST-Array
): array
{
    $passwords = [];

    foreach( $fieldIds as $fieldId )
    {
        if( ( $fields[$fieldId]['type'] ?? null ) != 'password' || !is_null($fields[$fieldId]['readonly']) || isset($passwords[$fieldId]) ) {
            continue;
        }

        $passwords[$fieldId] = cbPasswordInput($pdo, (int)$permission['clientId'], $postId, (int)$fieldId, $postArray[$postId][$fieldId] ?? null);

        if( isset($postArray[$postId][$fieldId]) ) {
            $postArray[$postId][$fieldId] = $passwords[$fieldId]['content'];
        }
    }

    return $passwords;
}



// Hochgeladene Dateien eines Feldes, null = keine. PHP sortiert sie nach Angabe, Beitrag und Feld.
function cbValidatePostFiles(
    mixed $filesArray,    # FILES-Array
    mixed $postId,        # Post-ID
    int|string $fieldId,  # Feld-ID
    bool $isUpload        # Upload-Feld (sonst Absätze, deren Felder ihre Dateien selbst heraussuchen)
): ?array
{
    if( !isset($filesArray['tmp_name'][$postId][$fieldId]) ) {
        return null;
    }

    $files = [];

    foreach( ['name', 'full_path', 'type', 'tmp_name', 'error', 'size'] as $key ) {
        $value = $filesArray[$key][$postId][$fieldId];
        $files[$key] = $isUpload ? $value['file'] ?? null : $value;
    }

    // Vorschaubild einer PDF (im Browser mit pdf.js erzeugt)
    if( $isUpload && isset($filesArray['tmp_name'][$postId][$fieldId]['pdfPreview']) ) {
        foreach( ['tmp_name', 'error', 'size'] as $key ) {
            $files['pdfPreview'][$key] = $filesArray[$key][$postId][$fieldId]['pdfPreview'];
        }
    }

    return $files;
}

?>
