<?php

namespace Cube\Approval;

use Cube\Access\Access;
use PDOException;

/* Freigabe-Prozesse für die Maske laden und speichern */

final class ApprovalService
{
    // Ist beim Prüfen der Angaben eine Abfrage fehlgeschlagen?
    private bool $failed = false;

    public function __construct(
        private readonly ApprovalRepository $processes,
        private readonly Access $access,
        private readonly array $lang
    ) {}

    // Angaben für die Leseansicht. Rückgabe null, wenn der Prozess nicht vollständig lesbar ist.
    public function view(
        ApprovalProcess $process
    ): ?ApprovalForm
    {
        $steps = $this->read('steps', fn() => $this->processes->steps($process->id), null);

        return $steps === null ? null : ApprovalForm::fromProcess($process, $steps, $this->options());
    }

    // Maske mit den gespeicherten Angaben, null = neuer Prozess. Rückgabe wie bei view().
    public function form(
        ?ApprovalProcess $process
    ): ?ApprovalForm
    {
        if( !$process ) {
            return ApprovalForm::blank($this->options());
        }

        $steps = $this->read('steps', fn() => $this->processes->steps($process->id), null);

        return $steps === null ? null : ApprovalForm::fromProcess($process, $steps, $this->options($steps));
    }

    // Angaben prüfen und speichern, $process null = neuer Prozess.
    // Rückgabe: ID des gespeicherten Prozesses, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?ApprovalProcess $process,
        array $post
    ): int|ApprovalForm
    {
        $this->failed = false;

        $steps = $process ? $this->read('steps', fn() => $this->processes->steps($process->id), []) : [];

        $form = ApprovalForm::fromPost($post, $this->options($steps), $this->lang,
            fn(string $name) => $this->read('name', fn() => $this->processes->nameTaken($name, $process?->id), false),
            fn(array $approvers) => $this->candidates($approvers)
        );

        // Nicht speichern: Ohne alle Gruppen und Benutzer gingen Prüfer verloren
        if( $this->failed ) {
            $form = $form->withError($this->lang['approval']['error'][5]);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            return $this->processes->transaction(fn() => $process ? $this->update($process, $form) : $this->create($form));
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withError($this->lang['approval']['error'][5]);
        }
    }

    private function create(
        ApprovalForm $form
    ): int
    {
        $id = $this->processes->insert($form->columns(), $this->access->ugcId());
        $this->processes->addSteps($id, $form->steps);

        return $id;
    }

    private function update(
        ApprovalProcess $process,
        ApprovalForm $form
    ): int
    {
        $this->processes->update($process->id, $form->columns(), $this->access->ugcId());

        // Anfragen merken sich nur die Nummer der Stufe und liefen sonst in einer anderen Stufe weiter.
        // Verglichen wird mit dem Stand in der Transaktion, nicht mit dem beim Öffnen der Maske.
        if( $form->changesFlow($this->processes->steps($process->id)) ) {
            $this->processes->restartRequests($process->id, $this->access->ugcId(), $this->access->userId());
        }

        $this->processes->removeSteps($process->id);
        $this->processes->addSteps($process->id, $form->steps);

        return $process->id;
    }

    // Auswahl der Prüfer, samt den in $steps zugewiesenen, die es nicht mehr gibt
    private function options(
        array $steps = []
    ): ApprovalOptions
    {
        $options = ApprovalOptions::create(
            $this->read('groups', fn() => $this->processes->groupRows(), []),
            $this->read('users', fn() => $this->processes->userRows(), []),
            $this->lang
        );

        [$groupIds, $userIds] = $options->missing($steps);

        if( !$groupIds && !$userIds ) {
            return $options;
        }

        $groups = $this->read('missing groups', fn() => $this->processes->groupNames($groupIds), []);
        $users = $this->read('missing users', fn() => $this->processes->people($userIds), []);

        return $options->withMissing(
            array_replace(array_fill_keys($groupIds, null), $groups),
            array_replace(array_fill_keys($userIds, null), array_map(fn(array $row) => ApprovalOptions::personName($row, $this->lang), $users))
        );
    }

    // Personen, die für diese Einträge gerade prüfen können, null = nicht feststellbar
    private function candidates(
        array $approvers
    ): ?array
    {
        $people = $this->processes->candidates($approvers, $this->lang);

        // Den Fehler hat cbApprovalCandidates() protokolliert
        if( $people === null ) {
            $this->failed = true;
        }

        return $people;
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
        error_log("PDO error ApprovalService {$what}: ". $e->getMessage());
    }
}
