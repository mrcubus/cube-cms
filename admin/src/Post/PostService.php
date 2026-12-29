<?php

namespace Cube\Post;

use cbPostConflictException;
use Cube\App;
use PDOException;

/* Beiträge prüfen, speichern und löschen */

// Eingaben prüft cbValidatePost(), gespeichert wird mit cbPostSave(): Beides nutzt auch die API. Hier steht, was im
// Backend dazugehört: Freigabe des Status, Vergleich mit dem Stand beim Öffnen, Versionen und Arbeitskopien.
final class PostService
{
    public function __construct(
        private readonly App $app,
        private readonly PostArea $area,
        private readonly PostRepository $posts
    )
    {
        foreach( ['cbCleanString', 'cbContentStatusApproval', 'cbPostCheckoutValidate', 'cbPostDelete', 'cbPostSaveApproval', 'cbPostVersion', 'cbValidateField', 'cbValidatePost'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }
    }

    // Eingaben eines Formulars prüfen. Rückgabe: ['data' => [Beitrag => Felder], 'error' => Meldungen, 'files' => Dateien]
    public function validate(
        array $content,
        array $files
    ): array
    {
        $urls = $unique = [];

        return cbValidatePost(
            $this->app->lang,
            $this->app->pdo,
            $this->app->permission,
            $this->app->param,
            $content,
            $files,
            $this->area->structure['edit'],
            $this->area->structure['all'],  # Regeln können auch ausgeblendete Felder ändern
            $this->area->fields,
            $this->area->container,
            $urls,
            $unique
        );
    }

    // Gespeicherte Angaben wie ein abgeschicktes Formular prüfen, z.B. aus einer Arbeitskopie
    // Rückgabe: ['content' => $content mit diesen Angaben, 'data' => Angaben, 'error' => Meldungen]
    public function restoreForm(
        Post $post,
        array $copy,     # post_checkout oder ['postId' => ..., 'data' => JSON]
        array $content   # Felder des Beitrags
    ): array
    {
        $result = cbPostCheckoutValidate($this->app->lang, $this->app->pdo, $this->app->permission, $this->app->param, $copy, $this->area->structure['edit'], $this->area->structure['all'], $this->area->fields, $this->area->container);
        $data = $result['data'][$post->id] ?? [];

        // Dateien gehören immer zum gespeicherten Beitrag
        foreach( $data as $fieldId => $field ) {
            if( ( $this->area->fields['edit'][$fieldId]['type'] ?? null ) !== 'upload' ) {
                $content[$fieldId] = $field;
            }
        }

        return ['content' => $content, 'data' => $data, 'error' => $result['error']];
    }

    // Neuen Beitrag speichern. Rückgabe: ID, null = nichts gespeichert
    public function create(
        array $result  # validate()
    ): ?int
    {
        // Braucht der gewählte Status eine Freigabe, wird der Beitrag als Entwurf angelegt
        $approval = cbContentStatusApproval($this->app->pdo, $this->app->permission, $this->area->container, $result['data'], key($result['data']), $this->area->fields, null);
        $id = is_string($approval) ? false : $this->write($result['data'], $result['files'], $approval);

        return $id ? (int)$id : null;
    }

    // Vorhandenen Beitrag speichern. Rückgabe: null = gespeichert, sonst die Meldung
    // Wirft cbPostConflictException, wenn ihn seit dem Öffnen der Maske jemand geändert hat
    public function save(
        Post $post,
        array $result,     # validate()
        array $files,      # Hochgeladene Dateien
        ?string $state,    # Stand beim Öffnen, siehe cbPostState()
        bool $newVersion   # Bisherigen Stand sichern? Zählt nur, wenn der Container die Wahl lässt
    ): ?string
    {
        // Braucht der neue Status eine Freigabe, wird der Inhalt gespeichert und der Status erst danach gesetzt
        $approval = cbContentStatusApproval($this->app->pdo, $this->app->permission, $this->area->container, $result['data'], key($result['data']), $this->area->fields, $post->workflow);

        if( is_string($approval) ) {
            return $this->app->lang['approval']['error'][$approval];
        }

        $saved = cbPostSaveIfUnchanged($this->app->pdo, (int)$this->app->permission['clientId'], $post->id, $state,
            fn() => cbPostVersionSave($this->app->pdo, $this->app->permission, $this->area->container, $post->id, $newVersion,
                fn() => $this->write($result['data'], $files, $approval)
            )
        );

        return $saved === false ? $this->app->lang['content']['error'][49] : null;
    }

    private function write(
        array $content,
        ?array $files,  # null = keine
        ?array $approval
    ): int|string|false|null
    {
        return cbPostSaveApproval(
            $this->app->pdo,
            $this->app->permission,
            $this->app->lang,
            $this->app->param,
            $content,
            $files,
            $this->area->structure['edit'],
            $this->area->fields,
            $this->area->container,
            $this->area->type->value,
            $approval
        );
    }

    // Eigene Arbeitskopie speichern, der Beitrag bleibt unverändert. Rückgabe: null = gespeichert, sonst die Meldung
    public function saveCopy(
        int $copyId,
        array $content,  # Eingaben, wie sie abgeschickt wurden
        array $files,
        ?string $state
    ): ?string
    {
        include_once C_BACKEND_PATH .'function/function.cbFilesUploaded.php';

        if( cbFilesUploaded($files) ) {
            return $this->app->lang['checkout']['error']['files'];
        }

        try {
            $this->posts->saveCopy($copyId, $content, cbPostStateInput($state));

            return null;
        } catch( PDOException $e ) {
            error_log('PDO error PostService saveCopy: '. $e->getMessage());
            return $this->app->lang['checkout']['error']['save'];
        }
    }

    // Was hat sich geändert, während die Maske offen war? Siehe cbPostConflict()
    // Rückgabe: ['message' => Meldung, 'fields' => Unterschiede, 'state' => aktueller Stand, ...]
    public function conflict(
        Post $post,
        ?string $state,
        cbPostConflictException $exception,
        array $data  # Geprüfte Eingaben
    ): array
    {
        $conflict = cbPostConflict($this->app->lang, $this->app->pdo, $this->app->permission, $post->id, $state, $exception->state, $data, $this->area->fields, $this->area->structure);
        $texts = $this->app->lang['content']['conflict'];

        if( $conflict['date'] === null ) {
            return ['message' => $texts['changed']] + $conflict;
        }

        $time = strtotime($conflict['date']);

        return ['message' => sprintf(
            $texts[$conflict['own'] ? 'changedOwn' : 'changedBy'],
            date('d.m.Y', $time),
            date($this->app->timeFormat, $time),
            $conflict['name'] ?? $this->app->lang['mdash']
        )] + $conflict;
    }



    // Löschen -------------------------------------------------------------------------------------

    // Endgültig, samt Absätzen, Verknüpfungen und Dateien. false = nichts gelöscht
    public function deleteFinal(
        Post $post
    ): bool
    {
        return cbPostDelete($this->app->pdo, $this->app->permission, $post->id, $this->area->id);
    }

    // false = nichts gelöscht
    public function clearTrash(
        bool $onlyOwn
    ): bool
    {
        try {
            return cbTransaction($this->app->pdo, function() use ( $onlyOwn ): bool
            {
                $ids = $this->posts->clearable($this->area->id, $onlyOwn);

                return !$ids || cbPostsDeleteFinal($this->app->pdo, (int)$this->app->permission['clientId'], $ids);
            });
        } catch( PDOException $e ) {
            error_log('PDO error PostService clearTrash: '. $e->getMessage());
            return false;
        }
    }
}
