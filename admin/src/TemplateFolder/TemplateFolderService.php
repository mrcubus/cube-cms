<?php

namespace Cube\TemplateFolder;

use Cube\Access\Access;
use PDOException;

/* Ordner für Templates für die Maske laden und speichern */

final class TemplateFolderService
{
    // Ist beim Laden für die Maske eine Abfrage fehlgeschlagen?
    private bool $failed = false;

    public function __construct(
        private readonly TemplateFolderRepository $folders,
        private readonly Access $access,
        private readonly array $lang
    ) {}

    // Maske mit den gespeicherten Angaben, null = neuer Ordner
    public function form(
        ?TemplateFolder $folder
    ): TemplateFolderForm
    {
        return $folder ? TemplateFolderForm::fromFolder($folder, $this->parents($folder)) : TemplateFolderForm::blank($this->parents(null));
    }

    // Angaben prüfen und speichern, $folder null = neuer Ordner.
    // Rückgabe: ID des gespeicherten Ordners, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?TemplateFolder $folder,
        array $post
    ): int|TemplateFolderForm
    {
        $this->failed = false;

        $form = TemplateFolderForm::fromPost($post, $this->parents($folder), $this->lang,
            fn(string $name) => $this->read('name', fn() => $this->folders->nameTaken($name, $folder?->id), false)
        );

        // Nicht speichern: Ohne die Liste aller Ordner ginge der Eltern-Ordner verloren
        if( $this->failed ) {
            $form = $form->withError($this->lang['templateContainer']['error'][8]);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            return $this->folders->transaction(fn() => $folder ? $this->update($folder, $form) : $this->create($form));
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withError($this->lang['templateContainer']['error'][8]);
        }
    }

    private function create(
        TemplateFolderForm $form
    ): int
    {
        return $this->folders->insert($form->columns() + ['depth' => $this->depth($form)], $this->access->ugcId());
    }

    private function update(
        TemplateFolder $folder,
        TemplateFolderForm $form
    ): int
    {
        $columns = $form->columns();
        $moved = $form->parentId !== $folder->parentId;
        $depth = $moved ? $this->depth($form) : $folder->depth;

        // Die Version steigt nur, wenn sich etwas geändert hat
        $this->folders->update($folder->id, $columns + ['depth' => $depth], $folder->differsFrom($columns), $this->access->ugcId());

        if( $moved ) {
            $this->folders->updateChildDepths($folder->id, $depth);
        }

        return $folder->id;
    }

    // Tiefe unter dem gewählten Eltern-Ordner, oberste Ebene = 1
    private function depth(
        TemplateFolderForm $form
    ): int
    {
        return $form->parentId === null ? 1 : ( $this->folders->find($form->parentId)?->depth ?? 0 ) + 1;
    }

    private function parents(
        ?TemplateFolder $folder
    ): array
    {
        return [0 => ['title' => $this->lang['content']['emptyOption'], 'depth' => 0]]
            + $this->read('parents', fn() => $this->folders->parents($this->lang, $folder?->id), []);
    }

    // Abfrage ausführen. Ein Fehler wird protokolliert und gemerkt, dann gilt $default.
    private function read(
        string $what,
        callable $query,
        mixed $default
    ): mixed
    {
        try {
            return $query();
        } catch( PDOException $e ) {
            $this->failed = true;
            $this->log($what, $e);
            return $default;
        }
    }

    private function log(
        string $what,
        PDOException $e
    ): void
    {
        error_log("PDO error TemplateFolderService {$what}: ". $e->getMessage());
    }
}
