<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;

/* Feldtyp Datei */

final class UploadType extends FieldType
{
    private const UNITS = ['byte' => 1, 'kb' => 1024, 'mb' => 1024 * 1024];

    // Programme und Skripte lassen sich nie erlauben
    private const FORBIDDEN = ['bat', 'exe', 'sh', 'ps1', 'msi', 'dll', 'com', 'bin', 'php', 'asp', 'aspx', 'jsp', 'py', 'rb', 'cgi', 'pl'];

    protected function defaults(): array
    {
        return [
            'filesizeMax' => '',
            'filesizeMaxUnit' => 'mb',
            'filesizeMin' => '',
            'filesizeMinUnit' => 'mb',
            'filetypeAllowed' => '',
            'filetypeForbidden' => '',
            'heightMax' => '',
            'heightMin' => '',
            'notEmpty' => false,
            'unique' => false,
            'widthMax' => '',
            'widthMin' => ''
        ];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $this->filesize($form);

        foreach( ['width' => [42, 43, 49], 'height' => [44, 45, 50]] as $name => $errors ) {
            $form->count("{$name}Min", $errors[0]);
            $form->count("{$name}Max", $errors[1]);
            $form->ascending("{$name}Min", "{$name}Max", $errors[2]);
        }

        $allowed = $this->filetypes($form, 'filetypeAllowed', 46);

        if( array_intersect($allowed, self::FORBIDDEN) ) {
            $form->error(83);
        }

        if( array_intersect($allowed, $this->filetypes($form, 'filetypeForbidden', 47)) ) {
            $form->error(48);
        }

        $columns = $this->displayColumns($form) + ['unique' => self::bit($form->flag('unique'))];

        // Die Datei eines Medien-Eintrags ist immer Pflicht
        if( !$form->isSystem() ) {
            $columns['notEmpty'] = self::bit($form->flag('notEmpty'));
        }

        foreach( ['filesizeMin', 'filesizeMinUnit', 'filesizeMax', 'filesizeMaxUnit', 'widthMin', 'widthMax', 'heightMin', 'heightMax', 'filetypeAllowed', 'filetypeForbidden'] as $name ) {
            $columns[$name] = $form->data[$name];
        }

        return $columns;
    }

    // Kleinste und größte Datei, verglichen wird in Byte
    private function filesize(
        FieldForm $form
    ): void
    {
        $bytes = [];

        foreach( ['filesizeMin' => 39, 'filesizeMax' => 40] as $name => $error )
        {
            $size = $form->text($name);
            $unit = $form->option("{$name}Unit", array_keys(self::UNITS), 'mb');

            if( $size === null ) {
                $form->data["{$name}Unit"] = 'mb';
            } elseif( !ctype_digit($size) ) {
                $form->error($error);
            } else {
                $bytes[] = $size * self::UNITS[$unit];
            }
        }

        if( count($bytes) === 2 && $bytes[0] >= $bytes[1] ) {
            $form->error(41);
        }
    }

    // Endungen, mit Komma getrennt. In $data steht die Liste danach ohne Leerstellen und Dubletten.
    private function filetypes(
        FieldForm $form,
        string $name,
        int $error
    ): array
    {
        $text = strtolower($form->text($name) ?? '');

        if( $text === '' ) {
            return [];
        }

        if( !preg_match('/^[a-z0-9, ]+$/', $text) ) {
            $form->error($error);
            return [];
        }

        $types = array_unique(array_filter(array_map('trim', explode(',', $text)), 'strlen'));
        $form->data[$name] = implode(', ', $types);

        return $types;
    }
}
