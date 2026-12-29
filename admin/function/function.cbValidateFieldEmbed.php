<?php

include_once(__DIR__ .'/function.cbContentContainerEmbed.php');

/* Inhalt vor dem Speichern validieren: Absätze */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
function cbValidateFieldEmbed(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    mixed $value     # Wert(e)
): array
{
    // Als Referenz: Die Absätze tragen ihre URLs und Werte für die ganze Seite ein
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission, 'files' => $filesArray, 'urlArray' => &$urlArray, 'uniqueArray' => &$uniqueArray] = $context;
    $data = [];

    // Wert des Feldes
    $data['content'] = $value ?? null;

    // __pre($data['content']);

    // Feld darf nicht leer sein
    if( $field['notEmpty'] == 1 && is_null($data['content']) )
    {
        $data['error'] = true;
        $data['errorCode'] = 31;
        $data['errorMsg'] = sprintf( $lang['content']['error'][7], $field['label'] );
    }

    else
    {
        // Wert vorhanden
        if( isset($data['content']) )
        {
            // __pre($data['content'], 'aqua', "#06 - data[content] im Embed");

            $embed = cbContentContainerEmbed($lang, $pdo, $permission, json_decode($field['containers'])[0]);

            // Jeden Absatz durchlaufen
            foreach( $data['content'] as $_postId => $post )
            {
                $filesArrayTmp = $filesArray;

                // Es wird nur der Wert benötigt, ob man einen neuen oder bestehenden
                // Post bearbeitet. Dazu wird die <action> abhängig vn der URL gespeichert.
                $paramArrayTmp['action'] = ( is_numeric($_postId) ? 'edit' : 'new' );

                // Embed validieren
                $resultEmbed = cbValidatePost(
                    $lang,                              # Sprachdatei
                    $pdo,                               # DB-Verbindung
                    $permission,                        # Zugriffsrechte
                    $paramArrayTmp,                     # URL-Parameter (hier nicht nötig)
                    [$_postId => $post],                # POST-Array
                    $filesArrayTmp,                     # FILES-Array
                    $embed['structure']['edit'] ?? [],  # Struktur des Containers
                    $embed['structure']['all'] ?? [],   # Gesamte Struktur (inkl. ausgeblendeter Felder)
                    $embed['fields'],                   # Felder des Containers
                    $embed['container'],                # Einstellungen des Containers
                    $urlArray,                          # Array mit Werten für URLs
                    $uniqueArray                        # Array mit eindeutigen Werten für ein Feld
                );

                // Daten-Array
                $data['content'][$_postId] = $resultEmbed['data'][$_postId] ?? [];

                // Fehler-Array
                if( !empty($resultEmbed['error']))
                {
                    $data['error'] = true;
                    $data['errorCode'] = 32;

                    // Sonderfall: Die Variable enthält alle Fehlermeldungen des Absatz als
                    // Array. Die der anderen Absätze bleiben erhalten.
                    $data['errorMsg'] = ( $data['errorMsg'] ?? [] ) + $resultEmbed['error'];
                }
            }
        }
    }

    return $data;
}

?>
