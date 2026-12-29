<?php

namespace Cube\RuleFolder;

use Cube\Access\Access;
use PDOException;

/* Ordner für Regeln für die Maske laden und speichern */

final class RuleFolderService
{
    // Ist beim Laden für die Maske eine Abfrage fehlgeschlagen?
    private bool $failed = false;

    public function __construct(
        private readonly RuleFolderRepository $folders,
        private readonly Access $access,
        private readonly array $lang
    ) {}

    // Maske mit den gespeicherten Angaben, null = neuer Ordner
    public function form(
        ?RuleFolder $folder
    ): RuleFolderForm
    {
        return $folder ? RuleFolderForm::fromFolder($folder, $this->parents($folder)) : RuleFolderForm::blank($this->parents(null));
    }

    // Angaben prüfen und speichern, $folder null = neuer Ordner.
    // Rückgabe: ID des gespeicherten Ordners, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?RuleFolder $folder,
        array $post
    ): int|RuleFolderForm
    {
        $this->failed = false;

        $form = RuleFolderForm::fromPost($post, $this->parents($folder), $this->lang,
            fn(string $name) => $this->read('name', fn() => $this->folders->nameTaken($name, $folder?->id), false)
        );

        // Nicht speichern: Ohne die Liste aller Ordner ginge der Eltern-Ordner verloren
        if( $this->failed ) {
            $form = $form->withError($this->lang['ruleContainer']['error'][7]);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            return $this->folders->transaction(fn() => $folder ? $this->update($folder, $form) : $this->create($form));
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withError($this->lang['ruleContainer']['error'][7]);
        }
    }

    private function create(
        RuleFolderForm $form
    ): int
    {
        return $this->folders->insert($form->columns() + ['depth' => $this->depth($form)], $this->access->ugcId());
    }

    private function update(
        RuleFolder $folder,
        RuleFolderForm $form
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
        RuleFolderForm $form
    ): int
    {
        return $form->parentId === null ? 1 : ( $this->folders->find($form->parentId)?->depth ?? 0 ) + 1;
    }

    private function parents(
        ?RuleFolder $folder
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
        error_log("PDO error RuleFolderService {$what}: ". $e->getMessage());
    }
}
