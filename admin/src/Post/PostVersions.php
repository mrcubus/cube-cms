<?php

namespace Cube\Post;

use Cube\App;
use PDOException;

/* Frühere Versionen eines Beitrags: vergleichen und zum Wiederherstellen vorbereiten */

// Gesichert werden sie beim Speichern, siehe cbPostVersionSave(). Zugeordnet wird über die Feld-ID: Felder, die es nicht
// mehr gibt oder die heute anders aufgebaut sind, stehen in den Angaben, die sich nicht übernehmen lassen.
final class PostVersions
{
    public function __construct(
        private readonly App $app,
        private readonly PostArea $area,
        private readonly Post $post
    )
    {
        self::load();
    }

    // Alle Versionen, die neueste zuerst: [Nummer => ['version', 'title', 'changed', 'name']]
    public static function list(
        App $app,
        Post $post
    ): array
    {
        self::load();

        return cbPostVersionList($app->pdo, $app->permission, $post->id);
    }

    // Eine Version wie in list(), dazu 'post' mit dem gesicherten Stand. null = gibt es nicht
    public function find(
        int $version
    ): ?array
    {
        return cbPostVersionRead($this->app->pdo, $this->app->permission, $this->post->id, $version);
    }

    // Unterschiede zwischen Beitrag und Version für cbContentView()
    public function changes(
        array $version,
        array $content  # Lesbare Felder des Beitrags
    ): array
    {
        $fields = $this->area->fields['view'];
        $old = cbPostVersionContent($this->app->pdo, $this->app->permission, $version['post'], $this->area->fields, 'view');

        // Status und Zeitraum werden nicht wiederhergestellt, sie stehen in lost()
        return array_filter(
            cbPostChanges($this->app->lang, $this->app->pdo, $this->app->permission, $content, $old, $fields, $this->area->structure['view']),
            fn(int $id) => !in_array($fields[$id]['fieldname'], C_POST_VERSION_KEEP, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    // Was sich nicht übernehmen lässt. Gelöschte Felder sieht nur, wer den Container verwalten darf.
    public function lost(
        array $version,
        bool $withDeletedFields
    ): array
    {
        try {
            $live = cbPostVersionSnapshot($this->app->pdo, (int)$this->app->permission['clientId'], $this->post->id)['post'] ?? null;
        } catch( PDOException $e ) {
            error_log('PDO error PostVersions lost: '. $e->getMessage());
            $live = null;
        }

        return cbPostVersionLost($this->app->lang, $this->app->pdo, $this->app->permission, $version['post'], $live, $withDeletedFields);
    }

    // Version in die Maske laden, gespeichert wird erst beim Absenden
    // Rückgabe wie PostService::restoreForm(), dazu 'lost'
    public function form(
        array $version,
        array $saved,    # Änderbare Felder des Beitrags
        array $content,  # Dieselben Felder, wie sie bisher in der Maske stehen (z.B. aus der Arbeitskopie)
        PostService $service,
        bool $withDeletedFields
    ): array
    {
        $ids = [];
        $values = cbPostVersionForm($this->app->pdo, $this->app->permission, $version['post'], $saved, $this->area->fields, $ids);

        // Geprüft wird wie bei einem abgeschickten Formular, Meldungen stehen direkt an den Feldern
        $form = $service->restoreForm($this->post, ['postId' => $this->post->id, 'data' => json_encode([$this->post->id => $values])], $content);

        return $form + ['lost' => [
            ...cbPostVersionRejected($this->app->lang, $this->app->pdo, $this->app->permission, $version['post'], $form['data'], $this->area->fields, $ids),
            ...$this->lost($version, $withDeletedFields)
        ]];
    }

    private static function load(): void
    {
        include_once C_BACKEND_PATH .'function/function.cbPostVersion.php';
        include_once C_BACKEND_PATH .'function/function.cbPostVersionView.php';
    }
}
