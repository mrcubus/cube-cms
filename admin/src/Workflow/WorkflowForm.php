<?php

namespace Cube\Workflow;

use Closure;

/* Inhalt der Maske eines Workflows: Name, Kommentar und Übergänge, dazu die Meldungen nach einer Prüfung */

// Auch die Leseansicht zeigt einen Workflow damit an.
final class WorkflowForm
{
    // Auswahl je Übergang: [Wert im Formular => gespeicherter Wert]
    public const MODES = ['none' => Workflow::NONE, 'direct' => Workflow::DIRECT, 'approval' => Workflow::APPROVAL];

    private function __construct(
        public readonly ?string $name,
        public readonly ?string $comment,
        public readonly array $transitions,  # [Übergang => Workflow::NONE, DIRECT oder APPROVAL]
        public readonly array $approvals,    # Prozesse der Übergänge "mit Freigabe": [Übergang => Prozess-ID]
        public readonly array $processes,    # Alle Prozesse: [ID => ['name' => ..., 'deleted' => bool]]
        public readonly array $errors = []
    ) {}

    // Neuer Workflow: nichts ist erlaubt außer dem direkten Einchecken
    public static function blank(
        array $processes
    ): self
    {
        $transitions = array_fill_keys(array_keys(Workflow::transitions()), Workflow::NONE);

        return new self(null, null, array_replace($transitions, ['checkin' => Workflow::DIRECT]), [], $processes);
    }

    public static function fromWorkflow(
        Workflow $workflow,
        array $approvals,
        array $processes
    ): self
    {
        return new self($workflow->name, $workflow->comment, $workflow->transitions, $approvals, $processes);
    }

    // Abgeschickte Angaben übernehmen und prüfen
    public static function fromPost(
        array $post,        # Angaben aus dem Formular (workflow[...])
        array $processes,
        array $lang,
        Closure $nameTaken  # Prüft, ob es den Namen (string) schon gibt
    ): self
    {
        $name = $post['name'] ?? null;
        $name = is_string($name) ? $name : null;

        $comment = $post['comment'] ?? null;
        $comment = is_string($comment) && $comment !== '' ? $comment : null;

        [$transitions, $approvals, $errors] = self::transitions($post, $processes, $lang);

        return new self($name, $comment, $transitions, $approvals, $processes, [...self::check($name, $comment, $lang, $nameTaken), ...$errors]);
    }

    public function withError(
        string $message
    ): self
    {
        return new self($this->name, $this->comment, $this->transitions, $this->approvals, $this->processes, [...$this->errors, $message]);
    }

    // Prozesse, die sich auswählen lassen
    public function selectableProcesses(): array
    {
        return array_filter($this->processes, fn(array $process) => !$process['deleted']);
    }

    // Werte für die Tabelle `workflow`: [Spalte => Wert], "nicht erlaubt" ist NULL
    public function columns(): array
    {
        return ['name' => $this->name, 'comment' => $this->comment] + array_map(fn(int $value) => $value ?: null, $this->transitions);
    }

    private static function check(
        ?string $name,
        ?string $comment,
        array $lang,
        Closure $nameTaken
    ): array
    {
        $errors = [];
        $text = $lang['workflow']['error'];

        // Zeichen, nicht Bytes: Umlaute zählen einfach
        if( $name === null || trim($name) === '' ) {
            $errors[] = $text[1];
        } elseif( mb_strlen($name) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['name'], 200);
        } elseif( $nameTaken($name) ) {
            $errors[] = $text[3];
        }

        if( $comment !== null && mb_strlen($comment) > 1000 ) {
            $errors[] = sprintf($text[2], $lang['label']['comment'], 1000);
        }

        return $errors;
    }

    // Rückgabe: [Übergänge, Prozesse, Meldungen]
    private static function transitions(
        array $post,
        array $processes,
        array $lang
    ): array
    {
        $transitions = $approvals = $errors = [];

        foreach( array_keys(Workflow::transitions()) as $transition )
        {
            $mode = $post['mode'][$transition] ?? null;
            $transitions[$transition] = is_string($mode) ? self::MODES[$mode] ?? Workflow::NONE : Workflow::NONE;

            if( $transitions[$transition] !== Workflow::APPROVAL ) {
                continue;
            }

            $processId = $post['process'][$transition] ?? null;
            $processId = is_scalar($processId) ? (int)$processId : 0;

            if( !Workflow::approvalAllowed($transition) ) {
                $errors[] = sprintf($lang['workflow']['error'][7], Workflow::label($transition, $lang));
            } elseif( isset($processes[$processId]) && !$processes[$processId]['deleted'] ) {
                $approvals[$transition] = $processId;
            } else {
                $errors[] = sprintf($lang['workflow']['error'][6], Workflow::label($transition, $lang));
            }
        }

        return [$transitions, $approvals, $errors];
    }
}
