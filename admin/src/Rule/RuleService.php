<?php

namespace Cube\Rule;

use Cube\Access\Access;
use PDOException;

/* Regeln für die Maske laden und speichern */

final class RuleService
{
    // Ist beim Laden für die Maske eine Abfrage fehlgeschlagen?
    private bool $failed = false;

    public function __construct(
        private readonly RuleRepository $rules,
        private readonly Access $access,
        private readonly array $lang
    ) {}

    // Maske mit den gespeicherten Angaben, null = neue Regel
    public function form(
        ?Rule $rule,
        array $folders  # Ordner, in die die Regel verschoben werden kann: [ID => ['title' => ..., 'depth' => ...]]
    ): RuleForm
    {
        return $rule ? RuleForm::fromRule($rule, $this->containers(), $folders) : RuleForm::blank($this->containers());
    }

    // Angaben prüfen und speichern, $rule null = neue Regel im Ordner $folderId.
    // Rückgabe: ID der gespeicherten Regel, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?Rule $rule,
        int $folderId,
        array $folders,
        array $post
    ): int|RuleForm
    {
        $this->failed = false;

        $form = RuleForm::fromPost($post, $rule, $this->containers(), $folders, $this->lang,
            fn(string $name) => $this->read('name', fn() => $this->rules->nameTaken($name, $rule?->id), false)
        );

        // Nicht speichern: Ohne die Liste der Container ginge verloren, wo die Regel verfügbar ist
        if( $this->failed ) {
            $form = $form->withError($this->lang['user']['error'][25]);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            if( !$rule ) {
                return $this->rules->insert($form->columns() + ['containerId' => $folderId], $this->access->ugcId());
            }

            $this->rules->update($rule->id, $form->columns() + ['containerId' => $form->folderId], $this->access->ugcId());
            return $rule->id;
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withError($this->lang['user']['error'][25]);
        }
    }

    // Beitragsarten und Medienordner untereinander wie im Baum: [ID => ['title' => ..., 'depth' => ..., 'type' => ...]]
    public function containers(): array
    {
        include_once C_BACKEND_PATH .'function/function.cbBuildNestedParentArray.php';

        $tree = cbBuildNestedParentArray($this->read('containers', fn() => $this->rules->containers(), []), $this->lang);
        cbSortNestedParentArray($tree, 'title', 'asc');

        return cbBuildFlatParentArray($tree);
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
        error_log("PDO error RuleService {$what}: ". $e->getMessage());
    }
}
