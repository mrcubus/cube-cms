<?php

namespace Cube\RuleAssignment;

/* Eingaben für die Zuweisung der Regeln: geprüfte Zeilen und Meldungen */

final class RuleAssignmentForm
{
    // Wann die Regel gilt und auf welche Beiträge, siehe cbRuleApplies()
    public const APPLY = ['always', 'hidden', 'visible'];
    public const MODES = ['api', 'backend', 'always'];

    private function __construct(
        public readonly array $rows,   # [Schlüssel => ['status' => ..., 'fieldId' => ..., 'ruleId' => ..., 'apply' => ..., 'mode' => ...]]
        public readonly array $errors
    ) {}

    public static function fromPost(
        array $post,       # Alle rules[...]
        array $fieldIds,
        array $ruleIds,
        array $lang
    ): self
    {
        $rows = $errors = [];

        // Erlaubte Werte und Nummer der Meldung
        $checks = [
            'fieldId' => ['field', $fieldIds, 4],
            'ruleId' => ['rule', $ruleIds, 5],
            'mode' => ['mode', self::MODES, 6],
            'apply' => ['apply', self::APPLY, 7]
        ];

        foreach( $post as $key => $input )
        {
            $input = is_array($input) ? $input : [];
            $row = ['status' => ( $input['status'] ?? null ) == 1 ? 'active' : 'inactive'];

            foreach( $checks as $column => [$name, $allowed, $error] )
            {
                $value = is_string($input[$name] ?? null) ? $input[$name] : '';
                $row[$column] = in_array($value, array_map('strval', $allowed), true) ? $value : null;

                if( $row[$column] === null ) {
                    $errors[] = $lang['contentContainer']['error'][$error];
                }
            }

            // Der Schlüssel steht wieder in der Maske
            $rows[ctype_alnum((string)$key) ? $key : cbRandomString()] = $row;
        }

        return new self($rows, $errors);
    }

    // Leere Zeile zum Hinzufügen
    public static function blankRow(): array
    {
        return ['status' => 'inactive', 'fieldId' => null, 'ruleId' => null, 'apply' => null, 'mode' => null];
    }
}
