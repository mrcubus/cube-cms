<?php

namespace Cube\Workflow;

/* Ein gespeicherter Workflow */

final class Workflow
{
    // Einstellung eines Übergangs
    public const NONE = 0;
    public const DIRECT = 1;
    public const APPROVAL = 2;  # Mit Freigabe, der Prozess steht in workflow_approval

    private function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?string $comment,
        public readonly bool $deleted,
        public readonly array $transitions  # [Übergang => NONE, DIRECT oder APPROVAL]
    ) {}

    // $row ist ein Datensatz der Tabelle `workflow` (SELECT *)
    public static function fromRow(
        array $row
    ): self
    {
        $transitions = [];

        foreach( array_keys(self::transitions()) as $transition ) {
            $value = (int)( $row[$transition] ?? self::NONE );
            $transitions[$transition] = in_array($value, [self::DIRECT, self::APPROVAL], true) ? $value : self::NONE;
        }

        return new self(
            (int)$row['id'],
            (string)$row['name'],
            $row['comment'] ?? null,
            ( $row['deleted'] ?? null ) == 1,
            $transitions
        );
    }

    // Alle Übergänge: [Spalte => [von, nach]]
    public static function transitions(): array
    {
        require_once __DIR__ .'/../../function/function.cbWorkflowTransitions.php';

        return cbWorkflowTransitions();
    }

    // Kann der Übergang eine Freigabe verlangen?
    public static function approvalAllowed(
        string $transition
    ): bool
    {
        require_once __DIR__ .'/../../function/function.cbWorkflowApprovalAllowed.php';

        return cbWorkflowApprovalAllowed(self::transitions()[$transition][1]);
    }

    // Beschriftung eines Übergangs, z.B. "Entwurf → Aktiv"
    public static function label(
        string $transition,
        array $lang
    ): string
    {
        [$from, $to] = self::transitions()[$transition];

        return $transition === 'checkin'
            ? $lang['label']['workflowCheckin']
            : sprintf($lang['workflow']['transition'], $lang['workflow'][$from], $lang['workflow'][$to]);
    }
}
