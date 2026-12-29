<?php

namespace Cube\Field\Type;

/* Einstellungen des Feldtyps Aktion aus dem Formular prüfen und vereinheitlichen */

final class ActionConfig
{
    // Rückgabe: ['config' => Einstellungen, 'error' => Meldungen]
    public static function fromPost(
        mixed $input,        # Alle field[action][...]
        array $targetFields,  # Quell- und Zielfelder des Containers, siehe FieldRepository::actionFields()
        array $lang
    ): array
    {
        $input = is_array($input) ? $input : [];
        $error = [];

        $config = [];

        // Button-Beschriftung
        $config['buttonLabel'] = ( isset($input['buttonLabel']) && is_string($input['buttonLabel']) && trim($input['buttonLabel']) != '' ) ? trim($input['buttonLabel']) : null;

        if( !is_null($config['buttonLabel']) && mb_strlen($config['buttonLabel']) > 200 ) {
            $error[] = $lang['fieldAction']['error'][7];
        }

        // URL (nur http/https)
        $config['url'] = ( isset($input['url']) && is_string($input['url']) ) ? trim($input['url']) : '';

        if( $config['url'] == '' || !filter_var($config['url'], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $config['url']) ) {
            $error[] = $lang['fieldAction']['error'][1];
        } elseif( strlen($config['url']) > 2000 ) {
            $error[] = $lang['fieldAction']['error'][2];
        }

        // Methode
        $config['method'] = ( isset($input['method']) && $input['method'] === 'GET' ) ? 'GET' : 'POST';

        // HTTP-Header (ein Header pro Zeile, Format "Name: Wert")
        $config['headers'] = [];
        if( isset($input['headers']) && is_string($input['headers']) )
        {
            foreach( preg_split('/\r\n|\r|\n/', $input['headers']) as $line )
            {
                $line = trim($line);

                if( $line === '' ) {
                    continue;
                }

                $config['headers'][] = $line;

                if( !preg_match('/^[A-Za-z0-9\-]+:\s*\S/', $line) ) {
                    $error[] = $lang['fieldAction']['error'][4];
                }
            }
        }

        // Fehlermeldung nur einmal ausgeben
        $error = array_values(array_unique($error));

        // Timeout in Sekunden
        $timeout = ( isset($input['timeout']) && is_scalar($input['timeout']) ) ? trim((string) $input['timeout']) : '10';
        $config['timeout'] = $timeout;

        if( !ctype_digit($timeout) || (int) $timeout < 1 || (int) $timeout > 60 ) {
            $error[] = $lang['fieldAction']['error'][3];
        } else {
            $config['timeout'] = (int) $timeout;
        }

        // Quellfelder (nur Felder des Containers)
        $config['sourceFields'] = [];
        if( isset($input['sourceFields']) && is_array($input['sourceFields']) )
        {
            foreach( $input['sourceFields'] as $fieldId )
            {
                if( is_scalar($fieldId) && ctype_digit((string) $fieldId) && array_key_exists( (int) $fieldId, $targetFields ) && !in_array( (int) $fieldId, $config['sourceFields'], true ) ) {
                    $config['sourceFields'][] = (int) $fieldId;
                }
            }
        }

        // Rückgabe: ein Wert oder mehrere Werte
        $config['response'] = ( isset($input['response']) && $input['response'] === 'multiple' ) ? 'multiple' : 'single';

        // Zuordnungen
        $config['mappings'] = [];
        $missingKey = false;

        if( isset($input['mappings']) && is_array($input['mappings']) )
        {
            foreach( $input['mappings'] as $mapping )
            {
                if( !is_array($mapping) ) {
                    continue;
                }

                $fieldId = ( isset($mapping['fieldId']) && is_scalar($mapping['fieldId']) && ctype_digit((string) $mapping['fieldId']) ) ? (int) $mapping['fieldId'] : 0;
                $key = ( isset($mapping['key']) && is_string($mapping['key']) ) ? trim($mapping['key']) : '';

                // Leere Zeilen ignorieren
                if( $fieldId === 0 && $key === '' ) {
                    continue;
                }

                // Zielfeld muss zum Container gehören
                if( !array_key_exists( $fieldId, $targetFields ) ) {
                    $fieldId = 0;
                }

                $condition = ( isset($mapping['condition']) && in_array( $mapping['condition'], ['always', 'empty', 'filled', 'equals', 'notEquals'], true ) ) ? $mapping['condition'] : 'always';

                // Vergleichswerte (ein Wert pro Zeile)
                $values = [];
                if( in_array( $condition, ['equals', 'notEquals'], true ) && isset($mapping['values']) && is_string($mapping['values']) )
                {
                    foreach( preg_split('/\r\n|\r|\n/', $mapping['values']) as $value )
                    {
                        if( trim($value) !== '' ) {
                            $values[] = trim($value);
                        }
                    }
                }

                $position = ( isset($mapping['position']) && in_array( $mapping['position'], ['replace', 'before', 'after'], true ) ) ? $mapping['position'] : 'replace';

                // Davor/dahinter nur bei Text-Feldern
                if( $fieldId !== 0 && $targetFields[$fieldId]['type'] != 'text' ) {
                    $position = 'replace';
                }

                $separator = ( isset($mapping['separator']) && is_string($mapping['separator']) && $position != 'replace' ) ? mb_substr( str_replace(['\n', '\t'], ["\n", "\t"], $mapping['separator']), 0, 20 ) : '';

                if( $config['response'] == 'multiple' && $key === '' ) {
                    $missingKey = true;
                }

                $config['mappings'][] = [
                    'key'       => mb_substr($key, 0, 200),
                    'fieldId'   => $fieldId,
                    'condition' => $condition,
                    'values'    => $values,
                    'position'  => $position,
                    'separator' => $separator
                ];
            }
        }

        // Mindestens eine Zuordnung mit Zielfeld
        $hasTarget = false;
        foreach( $config['mappings'] as $mapping )
        {
            if( $mapping['fieldId'] !== 0 ) {
                $hasTarget = true;
            }
        }

        if( $hasTarget === false || in_array( 0, array_column($config['mappings'], 'fieldId'), true ) ) {
            $error[] = $lang['fieldAction']['error'][5];
        }

        if( $missingKey === true ) {
            $error[] = $lang['fieldAction']['error'][6];
        }

        return [
            'config' => $config,
            'error'  => $error
        ];
    }
}
