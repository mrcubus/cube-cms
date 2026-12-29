<?php

namespace Cube\Post;

use Cube\Database\Repository;
use PDO;

/* Vorschaubilder zur Datei eines Upload-Felds (siehe PostFile) */

final class PostThumbnails extends Repository
{
    // Rückgabe: [Feld-ID => Einstellungen und 'currentPath' = bisheriges Bild]
    public function fields(
        array $post,  # ['clientId', 'containerId', 'postId']
        int $fieldId  # Upload-Feld
    ): array
    {
        $rows = $this->run("SELECT f.`id`, f.`fieldname`, f.`type`, f.`width`, f.`height`, f.`filetype`, f.`keepratio`, f.`background`, f.`upscale`, f.`mode`, f.`quality`, c.`content` AS `currentPath`
FROM `{$this->prefix}fields` AS f
LEFT JOIN `{$this->prefix}content` AS c ON c.`fieldId` = f.`id` AND c.`postId` = :postId
WHERE f.`clientId` = :clientId AND f.`containerId` = :containerId AND f.`targetField` = :fieldId AND f.`type` = 'thumbnail'", [
            ':postId' => $post['postId'],
            ':clientId' => $post['clientId'],
            ':containerId' => $post['containerId'],
            ':fieldId' => $fieldId
        ])->fetchAll(PDO::FETCH_ASSOC);

        return array_column($rows, null, 'id');
    }

    // Rückgabe: [Feld-ID => Werte für die Content-Tabelle]. Was sich nicht erzeugen lässt, fehlt: Der Beitrag wird trotzdem gespeichert.
    public function create(
        array $post,
        array $fields,          # Felder aus fields()
        ?string $source,        # Vollständiger Pfad des Ausgangsbilds
        ?string $focus = null,  # Fokuspunkt, z.B. "50/20"
        bool $newPath = false   # In einem neuen Verzeichnis ablegen
    ): array
    {
        if( !$fields ) {
            return [];
        }

        if( !extension_loaded('imagick') && !extension_loaded('gd') ) {
            error_log('PostThumbnails: übersprungen, weder Imagick noch GD ist geladen (Post '. $post['postId'] .')');
            return [];
        }

        $file = pathinfo($source);
        include_once C_BACKEND_PATH .'function/function.cbImageSize.php';
        $dimensions = cbImageSize($source);
        $created = [];

        foreach( $fields as $id => $field )
        {
            $thumbnail = cbPostSaveThumbnail($this->pdo, ['clientId' => $post['clientId']], $id, $field, $file, $dimensions, (int)$post['postId'], $focus, $newPath ? 1 : null);

            if( $thumbnail !== null ) {
                $created[$id] = [
                    'content' => $thumbnail['path'],
                    'filesize' => $thumbnail['filesize'],
                    'width' => $thumbnail['width'],
                    'height' => $thumbnail['height']
                ];
            }
        }

        return $created;
    }
}