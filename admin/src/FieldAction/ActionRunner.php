<?php

namespace Cube\FieldAction;

/* Feldtyp "Aktion": Werte an den fremden Dienst schicken und seine Antwort den Zielfeldern zuordnen */

final class ActionRunner
{
    public function __construct(
        private readonly array $lang,
        private readonly array $config,  # Einstellungen des Felds, siehe Field\Type\ActionConfig
        private readonly array $fields   # Erlaubte Quell- und Zielfelder, siehe FieldRepository::actionFields()
    )
    {
    }

    // Rückgabe für das JavaScript: ['ok', 'message', 'fields' => [Feld-ID => ['type', 'value']], 'changed' => Anzahl, 'skipped' => Namen]
    public function run(
        array $values  # Ungespeicherte Werte aus dem Formular: [Feld-ID => Wert]
    ): array
    {
        $current = [];
        foreach( $this->fields as $id => $field ) {
            $current[$id] = ActionValue::fromForm($field['type'], $values[$id] ?? null);
        }

        try {
            $answer = new ServiceAnswer(ServiceCall::send($this->config, $this->payload($current)), $this->config['response'] === 'multiple');
        } catch( ServiceException $e ) {
            return $this->result(false, $this->lang['fieldAction'][$e->text] . ( $e->getMessage() === '' ? '' : ' ('. $e->getMessage() .')' ));
        }

        [$new, $skipped] = $this->apply($answer, $current);
        $changed = $this->changed($current, $new);

        $message = $changed ? sprintf($this->lang['fieldAction']['result'], count($changed)) : $this->lang['fieldAction']['resultNone'];
        if( $skipped ) {
            $message .= ' '. sprintf($this->lang['fieldAction']['resultSkipped'], implode(', ', $skipped));
        }

        return $this->result(true, $message, $changed, $skipped);
    }

    // Was der Dienst bekommt: [Feldname => Wert]
    private function payload(
        array $current
    ): array
    {
        $payload = [];
        foreach( $this->config['sourceFields'] as $id ) {
            if( isset($this->fields[$id]) ) {
                $payload[$this->fields[$id]['fieldname']] = ActionValue::forService($this->fields[$id]['type'], $current[$id]);
            }
        }

        return $payload;
    }

    // Zuordnungen der Reihe nach anwenden, jede sieht schon das Ergebnis der vorigen.
    //
    // Rückgabe: [neue Werte aller Felder, Namen der Felder mit unpassendem Wert]
    private function apply(
        ServiceAnswer $answer,
        array $current
    ): array
    {
        $skipped = [];

        foreach( $this->config['mappings'] as $mapping )
        {
            $field = $this->fields[$mapping['fieldId']] ?? null;
            $value = $field === null ? null : $answer->value($mapping['key']);

            // Unbekanntes Feld oder nichts zurückbekommen
            if( $value === null || $value === '' ) {
                continue;
            }

            $new = ActionValue::fromAnswer($field['type'], $value);

            if( $new === null ) {
                $skipped[] = $field['label'];
                continue;
            }

            $old = $current[$mapping['fieldId']];

            if( $this->applies($mapping, $field['type'], $old) ) {
                $current[$mapping['fieldId']] = $field['type'] === 'text' ? $this->join($mapping, $old, $new) : $new;
            }
        }

        return [$current, array_values(array_unique($skipped))];
    }

    // Trifft die Bedingung auf den bisherigen Wert zu?
    private function applies(
        array $mapping,
        string $type,
        string|array $old
    ): bool
    {
        $text = ActionValue::text($type, $old);

        return match( $mapping['condition'] ) {
            'empty'     => $text === '',
            'filled'    => $text !== '',
            'equals'    => ActionValue::isIn($type, $text, $mapping['values']),
            'notEquals' => !ActionValue::isIn($type, $text, $mapping['values']),
            default     => true
        };
    }

    // Text ersetzen, davor oder dahinter setzen
    private function join(
        array $mapping,
        string $old,
        string $new
    ): string
    {
        return match( $old === '' ? 'replace' : $mapping['position'] ) {
            'before' => $new . $mapping['separator'] . $old,
            'after'  => $old . $mapping['separator'] . $new,
            default  => $new
        };
    }

    private function changed(
        array $old,
        array $new
    ): array
    {
        $changed = [];
        foreach( $new as $id => $value )
        {
            if( $value === $old[$id] ) {
                continue;
            }

            $type = $this->fields[$id]['type'];
            $changed[$id] = [
                'type' => $type,
                // Dezimalzeichen wie im Formular
                'value' => $type === 'float' ? str_replace('.', $this->lang['floatReplace'], $value) : $value
            ];
        }

        return $changed;
    }

    private function result(
        bool $ok,
        string $message,
        array $fields = [],
        array $skipped = []
    ): array
    {
        return ['ok' => $ok, 'message' => $message, 'fields' => $fields, 'changed' => count($fields), 'skipped' => $skipped];
    }
}