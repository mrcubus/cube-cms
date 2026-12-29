<?php

namespace Cube\Workflow;

use Cube\Access\Access;
use PDOException;

/* Workflows für die Maske laden und speichern */

final class WorkflowService
{
    // Ist beim Prüfen der Angaben eine Abfrage fehlgeschlagen?
    private bool $failed = false;

    public function __construct(
        private readonly WorkflowRepository $workflows,
        private readonly Access $access,
        private readonly array $lang
    ) {}

    // Maske mit den gespeicherten Angaben, null = neuer Workflow. Rückgabe null, wenn der Workflow nicht vollständig lesbar ist.
    public function form(
        ?Workflow $workflow
    ): ?WorkflowForm
    {
        $processes = $this->processes();

        if( !$workflow ) {
            return WorkflowForm::blank($processes);
        }

        try {
            return WorkflowForm::fromWorkflow($workflow, $this->workflows->approvals($workflow->id), $processes);
        } catch( PDOException $e ) {
            $this->log('form', $e);
            return null;
        }
    }

    // Angaben prüfen und speichern, $workflow null = neuer Workflow.
    // Rückgabe: ID des gespeicherten Workflows, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?Workflow $workflow,
        array $post
    ): int|WorkflowForm
    {
        $this->failed = false;

        $form = WorkflowForm::fromPost($post, $this->processes(), $this->lang,
            fn(string $name) => $this->read('name', fn() => $this->workflows->nameTaken($name, $workflow?->id), false)
        );

        // Ohne vollständige Prüfung nicht speichern
        if( $this->failed ) {
            $form = $form->withError($this->lang['workflow']['error'][5]);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            return $this->workflows->transaction(function() use ( $workflow, $form ): int
            {
                $ugcId = $this->access->ugcId();

                if( $workflow ) {
                    $id = $workflow->id;
                    $this->workflows->update($id, $form->columns(), $ugcId);
                } else {
                    $id = $this->workflows->insert($form->columns(), $ugcId);
                }

                $this->workflows->replaceApprovals($id, $form->approvals);

                return $id;
            });
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withError($this->lang['workflow']['error'][5]);
        }
    }

    private function processes(): array
    {
        return $this->read('processes', fn() => $this->workflows->processes(), []);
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
        error_log("PDO error WorkflowService {$what}: ". $e->getMessage());
    }
}
