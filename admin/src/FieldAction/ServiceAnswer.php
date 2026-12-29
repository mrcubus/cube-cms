<?php

namespace Cube\FieldAction;

/* Antwort des fremden Dienstes: JSON oder reiner Text */

final class ServiceAnswer
{
    private readonly mixed $data;

    public function __construct(
        string $body,
        private readonly bool $isMultiple  # Mehrere Werte: Jeder braucht einen Schlüssel, die Antwort muss ein JSON-Objekt oder eine Liste sein
    )
    {
        $body = trim($body);
        $data = json_decode($body, true);
        $isJson = json_last_error() === JSON_ERROR_NONE;

        // Text in einem anderen Zeichensatz ließe sich nicht an das Formular zurückgeben
        if( $isMultiple ? !is_array($data) : !mb_check_encoding($body, 'UTF-8') ) {
            throw new ServiceException('errorResponse');
        }

        $this->data = $isJson ? $data : $body;
    }

    // $key: Weg zum Wert, z.B. "adresse.ort" oder "0.name", '' = ganze Antwort. Rückgabe: null = gibt es nicht
    public function value(
        string $key
    ): mixed
    {
        if( $key === '' ) {
            return $this->isMultiple ? null : $this->data;
        }

        $value = $this->data;
        foreach( explode('.', $key) as $part ) {
            $value = is_array($value) ? $value[$part] ?? null : null;
        }

        return $value;
    }
}