<?php

namespace Cube\Approval;

use Closure;

/* Inhalt der Maske eines Freigabe-Prozesses: Name, Kommentar und Stufen, dazu die Meldungen nach einer Prüfung */

// Auch die Leseansicht zeigt einen Prozess damit an. Aufbau der Stufen siehe ApprovalRepository::steps().
final class ApprovalForm
{
    // Regeln einer Stufe: eine Zustimmung genügt, alle Einträge, Mindestanzahl
    public const MODES = ['any', 'all', 'min'];

    // "Zur Überarbeitung" führt zurück an die anfragende Person oder die vorherige Stufe
    public const ON_REJECT = ['author', 'previousStep'];

    public const EMPTY_STEP = [
        'name' => null,
        'mode' => 'any',
        'minApprovals' => null,
        'selfApproval' => null,
        'onReject' => 'author',
        'includeSubgroups' => null,
        'groups' => [],
        'users' => [],
        'approvers' => []
    ];

    private function __construct(
        public readonly ?string $name,
        public readonly ?string $comment,
        public readonly array $steps,
        public readonly ApprovalOptions $options,
        public readonly array $errors = []
    ) {}

    // Neuer Prozess mit einer leeren Stufe
    public static function blank(
        ApprovalOptions $options
    ): self
    {
        return new self(null, null, [self::EMPTY_STEP], $options);
    }

    public static function fromProcess(
        ApprovalProcess $process,
        array $steps,
        ApprovalOptions $options
    ): self
    {
        return new self($process->name, $process->comment, $steps, $options);
    }

    // Abgeschickte Angaben übernehmen und prüfen
    public static function fromPost(
        array $post,         # Angaben aus dem Formular (approval[...])
        ApprovalOptions $options,
        array $lang,
        Closure $nameTaken,  # Prüft, ob es den Namen (string) schon gibt
        Closure $candidates  # Personen, die für die Einträge (array) gerade prüfen können, null = nicht feststellbar
    ): self
    {
        $name = $post['name'] ?? null;
        $name = is_string($name) ? $name : null;

        $comment = $post['comment'] ?? null;
        $comment = is_string($comment) && $comment !== '' ? $comment : null;

        $steps = [];
        $errors = self::check($name, $comment, $lang, $nameTaken);
        $text = $lang['approval']['error'];

        // Die Reihenfolge im Formular ist die Reihenfolge der Stufen
        foreach( is_array($post['steps'] ?? null) ? $post['steps'] : [] as $postedStep )
        {
            if( !is_array($postedStep) ) {
                continue;
            }

            $step = self::step($postedStep, $options);
            $steps[] = $step;

            foreach( self::checkStep($step, $lang, $candidates) as $message ) {
                $errors[] = sprintf($text[6], count($steps), $message);
            }
        }

        if( !$steps ) {
            $errors[] = $text[12];
        }

        return new self($name, $comment, $steps, $options, $errors);
    }

    public function withError(
        string $message
    ): self
    {
        return new self($this->name, $this->comment, $this->steps, $this->options, [...$this->errors, $message]);
    }

    // Werte für die Tabelle `approval_process`: [Spalte => Wert]
    public function columns(): array
    {
        return ['name' => $this->name, 'comment' => $this->comment];
    }

    // Verlaufen Anfragen mit diesen Stufen anders als mit den bisherigen? Die Bezeichnung und "Zur Überarbeitung"
    // berühren erteilte Zustimmungen nicht und zählen deshalb nicht.
    public function changesFlow(
        array $oldSteps
    ): bool
    {
        $flow = fn(array $steps) => array_map(function(array $step): array
        {
            $approvers = array_map(fn(array $approver) => $approver['type'] .'#'. ( $approver['groupId'] ?? $approver['userId'] ) .'#'. (int)$approver['includeSubgroups'], $step['approvers']);
            sort($approvers);

            return [$step['mode'], $step['mode'] === 'min' ? (int)$step['minApprovals'] : 0, (int)$step['selfApproval'], $approvers];
        }, $steps);

        return $flow($oldSteps) !== $flow($this->steps);
    }

    private static function check(
        ?string $name,
        ?string $comment,
        array $lang,
        Closure $nameTaken
    ): array
    {
        $errors = [];
        $text = $lang['approval']['error'];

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

    // Eine Stufe aus dem Formular. Prüfer, die nicht zur Auswahl stehen, fallen weg.
    private static function step(
        array $post,
        ApprovalOptions $options
    ): array
    {
        $name = $post['name'] ?? null;
        $name = is_string($name) ? trim($name) : '';
        $mode = in_array($post['mode'] ?? null, self::MODES, true) ? $post['mode'] : 'any';
        $min = $post['minApprovals'] ?? null;
        $min = $mode === 'min' && is_string($min) && ctype_digit($min) ? (int)$min : 0;
        $subgroups = ( $post['includeSubgroups'] ?? null ) === '1' ? 1 : null;
        $groups = self::ids($post['groups'] ?? null, $options->groups);
        $users = self::ids($post['users'] ?? null, $options->users);

        return [
            'name' => $name === '' ? null : $name,
            'mode' => $mode,
            'minApprovals' => $min ?: null,
            'selfApproval' => ( $post['selfApproval'] ?? null ) === '1' ? 1 : null,
            'onReject' => in_array($post['onReject'] ?? null, self::ON_REJECT, true) ? $post['onReject'] : 'author',
            'includeSubgroups' => $subgroups,
            'groups' => $groups,
            'users' => $users,
            'approvers' => [
                ...array_map(fn(int $id) => ['type' => 'group', 'groupId' => $id, 'userId' => null, 'includeSubgroups' => $subgroups], $groups),
                ...array_map(fn(int $id) => ['type' => 'user', 'groupId' => null, 'userId' => $id, 'includeSubgroups' => null], $users)
            ]
        ];
    }

    private static function ids(
        mixed $posted,
        array $allowed
    ): array
    {
        $ids = array_map('intval', array_filter(is_array($posted) ? $posted : [], 'is_scalar'));

        return array_values(array_unique(array_filter($ids, fn(int $id) => isset($allowed[$id]))));
    }

    // Kann die Stufe überhaupt freigegeben werden?
    private static function checkStep(
        array $step,
        array $lang,
        Closure $candidates
    ): array
    {
        $errors = [];
        $text = $lang['approval']['error'];

        if( $step['name'] !== null && mb_strlen($step['name']) > 200 ) {
            $errors[] = sprintf($text[2], $lang['label']['name'], 200);
        }

        if( $step['mode'] === 'min' && $step['minApprovals'] === null ) {
            $errors[] = $text[7];
        }

        if( !$step['approvers'] ) {
            $errors[] = $text[8];
            return $errors;
        }

        $people = $candidates($step['approvers']);

        // Nicht feststellbar: Das meldet ApprovalService
        if( $people === null ) {
            return $errors;
        }

        if( !$people ) {
            $errors[] = $text[9];
        } elseif( $step['mode'] === 'min' && count($people) < (int)$step['minApprovals'] ) {
            $errors[] = sprintf($text[10], count($people));
        }

        // Bei "alle" braucht jeder Eintrag mindestens eine mögliche Person
        elseif( $step['mode'] === 'all' && count(array_unique(array_merge(...array_column($people, 'entries')))) < count($step['approvers']) ) {
            $errors[] = $text[11];
        }

        return $errors;
    }
}
