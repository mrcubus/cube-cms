<?php

/* Container-Struktur auslesen */

function cbContentContainerStructure(
    array $lang,       # Sprachdatei
    PDO $pdo,          # DB-Verbindung
    array $permission, # Zugriffsrechte
    int $containerId,  # Container-ID
    array $fields      # Alle Felder des Containers
)
{
    // Struktur des Containers auslesen
    $sql = "SELECT `structure` FROM `" . C_TABLEPREFIX . "content_container` WHERE `id` = :containerId AND `clientId` = :clientId AND `structure` IS NOT NULL LIMIT 1";
    // __pre($sql, 'select', '#20 - Struktur des Containers auslesen');

    $structure['all'] = null;
    $structure['edit'] = null;
    $structure['view'] = null;

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':containerId' => $containerId,
            ':clientId' => $permission['clientId']
        ]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if( $result )
        {
            // Gesamte Struktur
            $structure['all'] = json_decode($result['structure'], true);
            // __pre($structure['all'], 'dark', '#21 - Feld-Struktur des Containers');

            // Struktur der lesbaren Felder
            $structure['view'] = $structure['all'];

            // Struktur der bearbeitbaren Felder
            $structure['edit'] = $structure['all'];

            // Alle Tabs durchlaufen
            foreach( $structure['all']['tabs'] as $tabId => $tabName )
            {
                if( !empty($structure['all']['fieldsets'][$tabId]['rows']) )
                {
                    // Alle Reihen durchlaufen
                    foreach( $structure['all']['fieldsets'][$tabId]['rows'] as $_rowId => $_row )
                    {
                        if( !empty($_row['blocks']) )
                        {
                            // Alle Blöcke
                            foreach( $_row['blocks'] as $blockId => $block )
                            {
                                if( !empty($block) )
                                {
                                    // Felder in die Struktur-Arrays setzen
                                    foreach( $block as $key => $fieldId )
                                    {
                                        if( !isset($structure['view']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]['comment']) ) {
                                            $structure['view']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]['comment'] = 0;
                                        }

                                        if( !isset($structure['edit']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]['comment']) ) {
                                            $structure['edit']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]['comment'] = 0;
                                        }

                                        if( isset($fields['view'][$fieldId]['comment']) && !is_null($fields['view'][$fieldId]['comment']) && strlen($fields['view'][$fieldId]['comment']) > 60 ) {
                                            $structure['view']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]['comment']++;
                                        }

                                        if( isset($fields['edit'][$fieldId]['comment']) && !is_null($fields['edit'][$fieldId]['comment']) && strlen($fields['edit'][$fieldId]['comment']) > 60 ) {
                                            $structure['edit']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]['comment']++;
                                        }

                                        if( !isset($fields['view'][$fieldId]) ) {
                                            unset($structure['view']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId][$key]);
                                        }

                                        if( !isset($fields['edit'][$fieldId]) ) {
                                            unset($structure['edit']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId][$key]);
                                        }
                                    }

                                    if( empty($structure['view']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]) ) {
                                        unset($structure['view']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]);
                                    }

                                    if( empty($structure['edit']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]) ) {
                                        unset($structure['edit']['fieldsets'][$tabId]['rows'][$_rowId]['blocks'][$blockId]);
                                    }

                                    if( empty($structure['view']['fieldsets'][$tabId]['rows'][$_rowId]['blocks']) ) {
                                        unset($structure['view']['fieldsets'][$tabId]['rows'][$_rowId]);
                                    }

                                    if( empty($structure['edit']['fieldsets'][$tabId]['rows'][$_rowId]['blocks']) ) {
                                        unset($structure['edit']['fieldsets'][$tabId]['rows'][$_rowId]);
                                    }

                                    if( empty($structure['view']['fieldsets'][$tabId]['rows'])) {
                                        unset($structure['view']['fieldsets'][$tabId]['rows']);
                                    }

                                    if( empty($structure['edit']['fieldsets'][$tabId]['rows'])) {
                                        unset($structure['edit']['fieldsets'][$tabId]['rows']);
                                    }

                                    if( empty($structure['view']['fieldsets'][$tabId]) ) {
                                        unset($structure['view']['fieldsets'][$tabId]);
                                        unset($structure['view']['tabs'][$tabId]);
                                    }

                                    if( empty($structure['edit']['fieldsets'][$tabId]) ) {
                                        unset($structure['edit']['fieldsets'][$tabId]);
                                        unset($structure['edit']['tabs'][$tabId]);
                                    }

                                    if( empty($structure['view']['tabs']) ) {
                                        $structure['view'] = [];
                                    }

                                    if( empty($structure['edit']['tabs']) ) {
                                        $structure['edit'] = [];
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

    } catch (PDOException $e) {
        error_log('PDO error: ' . $e->getMessage());

        // Unterscheidet den Fehler von einem Container ohne Struktur, siehe cbContentContainerEmbed()
        $structure['failed'] = true;
    }

    return $structure;
}

?>