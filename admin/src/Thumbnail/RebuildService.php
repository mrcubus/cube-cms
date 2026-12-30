<?php

namespace Cube\Thumbnail;

use Cube\Field\Field;
use PDO;

/* Thumbnails eines Felds in kleinen Schritten neu erzeugen */

final class RebuildService
{
    // Beiträge je Aufruf
    private const STEP = 10;

    public function __construct(
        private readonly PDO $pdo,
        private readonly RebuildRepository $jobs,
        private readonly array $permission
    ) {}

    // Nächster Schritt des Auftrags. Rückgabe: ['total' => Beiträge insgesamt, 'done' => davon fertig],
    // null = fertig, false = es gibt keinen Auftrag. Bei einem Fehler bleibt alles beim Alten, er geht an den Aufrufer.
    public function step(
        Field $field
    ): array|null|false
    {
        return cbTransaction($this->pdo, function() use ( $field ): array|null|false
        {
            $lastId = $this->jobs->lastId($field);

            if( $lastId === null ) {
                return false;
            }

            $posts = $this->jobs->next($field, $lastId, self::STEP);

            if( !$posts ) {
                $this->jobs->finish($field);
                return null;
            }

            foreach( $posts as $post )
            {
                $thumbnail = $this->create($field, $post);

                if( $thumbnail ) {
                    $this->jobs->saveThumbnail($field, $post, $thumbnail);
                }
            }

            $lastId = end($posts)['postId'];
            $this->jobs->saveProgress($field, $lastId);

            [$total, $done] = $this->jobs->progress($field, $lastId);

            return ['total' => $total, 'done' => $done];
        });
    }

    public function cancel(
        Field $field
    ): bool
    {
        $this->jobs->finish($field);

        return true;
    }

    // null = Die Datei fehlt oder ist kein Bild. Dann bleibt das bisherige Thumbnail, die übrigen Beiträge folgen trotzdem.
    private function create(
        Field $field,
        array $post
    ): ?array
    {
        include_once C_BACKEND_PATH .'function/function.cbImageSize.php';

        $source = C_MEDIA_PATH . $post['source'];
        $dimensions = is_file($source) ? @cbImageSize($source) : false;

        if( !$dimensions ) {
            return null;
        }

        // cbCreateThumbnail() erwartet Schalter wie in der Datenbank: 1 oder null
        $settings = [
            'keepratio' => $field->values['keepRatio'] ? 1 : null,
            'upscale' => $field->values['upscale'] ? 1 : null
        ];

        foreach( ['width', 'height', 'filetype', 'background', 'mode', 'quality'] as $name ) {
            $settings[$name] = $field->values[$name];
        }

        if( $post['thumbnail'] !== null && file_exists(C_MEDIA_PATH . $post['thumbnail']) ) {
            $settings['currentPath'] = $post['thumbnail'];
        }

        return cbPostSaveThumbnail($this->pdo, $this->permission, $field->id, $settings, pathinfo($source), $dimensions, $post['postId'], $post['focus'], null);
    }
}
