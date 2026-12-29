<?php

/* Inhalte eines Posts für den Export auslesen. Exportiert werden alle Felder, die in der Struktur
   der Lesen- ODER der Bearbeiten-Ansicht des Containers verwendet werden. Eingebettete Posts
   (Absätze) werden ebenso mit der Struktur ihres eigenen Containers ausgelesen. */

function cbExportContent(
    array $lang,        # Sprachdatei
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    int $postId,        # Post-ID
    int $containerId,   # Container-ID des Posts
    array $visited = [] # Bereits ausgelesene Posts (Schutz vor Endlosschleifen bei Absätzen)
): array
{
    include_once C_BACKEND_PATH .'function/function.cbContentContainerContent.php';

    $visited[] = $postId;

    // Inhalte beider Ansichten zusammenführen (Schlüssel = Feld-ID, Inhalt ist in beiden Modi gleich aufgebaut)
    $content = cbContentContainerContent($lang, $pdo, $permission, $postId, 'view')
             + cbContentContainerContent($lang, $pdo, $permission, $postId, 'edit');

    $usedFields = cbExportStructureFields($lang, $pdo, $permission, $containerId);

    foreach( $content as $fieldId => $field )
    {
        // Feld wird in keiner der beiden Strukturen verwendet
        if( !in_array( (int)$fieldId, $usedFields, true ) ) {
            unset($content[$fieldId]);
            continue;
        }

        // Absätze: eingebettete Posts neu auslesen, damit auch dort beide Ansichten berücksichtigt werden
        if(
            in_array( $field['type'] ?? null, ['link', 'relation'], true ) &&
            ( $field['mode'] ?? null ) == 'embed' &&
            !empty($field['content']) && is_array($field['content'])
        ) {
            foreach( array_keys($field['content']) as $targetId )
            {
                $targetContainerId = cbExportPostContainer($pdo, $permission, (int)$targetId);

                // Container nicht ermittelbar oder Post bereits ausgelesen: Inhalt nicht exportieren
                if( is_null($targetContainerId) || in_array( (int)$targetId, $visited, true ) ) {
                    unset($content[$fieldId]['content'][$targetId]);
                    continue;
                }

                $content[$fieldId]['content'][$targetId] = cbExportContent($lang, $pdo, $permission, (int)$targetId, $targetContainerId, $visited);
            }
        }
    }

    // Reihenfolge nach Feld-ID wie bei einem einzelnen Aufruf
    ksort($content);

    return $content;
}

// IDs aller Felder, die in der Struktur der Lesen- oder Bearbeiten-Ansicht eines Containers verwendet werden
function cbExportStructureFields( array $lang, PDO $pdo, array $permission, int $containerId ): array
{
    // Je Container nur einmal ermitteln (bei mehreren Absätzen aus demselben Container)
    static $cache = [];

    if( isset($cache[$containerId]) ) {
        return $cache[$containerId];
    }

    include_once C_BACKEND_PATH .'function/function.cbContentContainerFields.php';
    include_once C_BACKEND_PATH .'function/function.cbContentContainerStructure.php';

    $fields = cbContentContainerFields($pdo, $permission, $containerId);
    $structure = cbContentContainerStructure($lang, $pdo, $permission, $containerId, $fields);

    $used = [];

    // Gleiche Auswertung wie in Post\PostArea: Blöcke enthalten Feld-IDs und einen Zähler "comment"
    foreach( ['view', 'edit'] as $mode )
    {
        foreach( $structure[$mode]['fieldsets'] ?? [] as $fieldset )
        {
            foreach( $fieldset['rows'] ?? [] as $row )
            {
                foreach( $row['blocks'] ?? [] as $block )
                {
                    foreach( $block as $key => $field )
                    {
                        if( $key !== 'comment' && isset($fields[$mode][$field]) ) {
                            $used[] = (int)$field;
                        }
                    }
                }
            }
        }
    }

    return $cache[$containerId] = array_values(array_unique($used));
}

// Container-ID eines Posts (NULL, wenn nicht vorhanden)
function cbExportPostContainer( PDO $pdo, array $permission, int $postId ): ?int
{
    $sql = "SELECT `containerId` FROM `". C_TABLEPREFIX ."posts` WHERE `id` = :postId AND `clientId` = :clientId LIMIT 1";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':postId' => $postId,
            ':clientId' => $permission['clientId']
        ]);

        $containerId = $stmt->fetchColumn();

        return ( $containerId === false || is_null($containerId) ) ? null : (int)$containerId;

    } catch (PDOException $e) {
        error_log('PDO error cbExportFilterContent #01: ' . $e->getMessage());
        return null;
    }
}

?>
