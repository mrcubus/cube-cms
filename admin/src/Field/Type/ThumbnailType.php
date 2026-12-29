<?php

namespace Cube\Field\Type;

use Cube\Field\FieldForm;
use Cube\Field\FieldRepository;
use RuntimeException;

/* Feldtyp Thumbnail */

final class ThumbnailType extends FieldType
{
    public const EDITABLE = false;
    public const LOCKABLE = false;
    public const HELP = false;

    // Bilder, die als Wasserzeichen taugen, und ihre maximale Größe in Byte
    private const WATERMARK_TYPES = ['jpg', 'jpeg', 'png', 'gif'];
    private const WATERMARK_SIZE = 5 * 1024 * 1024;

    protected function defaults(): array
    {
        return [
            'background' => '#000000',
            'filetype' => 'jpg',
            'height' => '',
            'keepRatio' => true,
            'mode' => 'scale',
            'quality' => 80,
            'rebuild' => false,
            'upscale' => false,
            'watermark' => false,
            'watermarkFile' => '',
            'watermarkPadding' => 5,
            'watermarkDimensionMax' => '',
            'watermarkDimensionMaxUnit' => 'percent',
            'watermarkX' => 'center',
            'watermarkY' => 'middle',
            'width' => ''
        ];
    }

    public function columns(
        FieldForm $form,
        FieldRepository $fields
    ): array
    {
        $columns = ['hideEmpty' => $this->hideEmpty($form), 'displayLabel' => $form->data['displayLabel']];

        // Beim Vorschaubild eines Medien-Eintrags stehen alle Einstellungen fest
        if( $form->isSystem() ) {
            return $columns;
        }

        // Upload-Feld, aus dessen Bildern die Thumbnails entstehen
        $reference = $form->option('reference', array_map('strval', array_keys($form->choices->uploads)), null);

        if( $reference === null ) {
            $form->error(82);
        }

        $this->image($form);
        $form->flag('rebuild');
        $this->watermark($form);

        foreach( ['note', 'width', 'height', 'filetype', 'mode', 'quality', 'background', 'watermarkX', 'watermarkY', 'watermarkPadding', 'watermarkDimensionMax', 'watermarkDimensionMaxUnit'] as $name ) {
            $columns[$name] = $form->data[$name];
        }

        return $columns + [
            'targetField' => $reference,
            'keepRatio' => self::bit($form->flag('keepRatio')),
            'upscale' => self::bit($form->flag('upscale')),
            'watermark' => self::bit($form->data['watermark'])
        ];
    }

    // Maße, Format, Qualität und Hintergrund
    private function image(
        FieldForm $form
    ): void
    {
        $width = $form->text('width');
        $height = $form->text('height');

        // Eine der beiden Angaben genügt
        if( $width === null && $height === null ) {
            $form->error(27);
        } else {
            if( !ctype_digit($width ?? '0') ) {
                $form->error(28);
            }

            if( !ctype_digit($height ?? '0') ) {
                $form->error(29);
            }
        }

        // 0 = Format des Originals
        $form->option('filetype', ['0', 'gif', 'jpg', 'png', 'webp'], 'jpg');
        $form->option('mode', ['crop', 'scale', 'fill'], 'scale');

        $quality = $form->text('quality');

        if( $quality === null ) {
            $form->error(31);
        } elseif( !FieldForm::isPercent($quality) ) {
            $form->error(32);
        }

        // Farbe als HEX-Code, die kurze Schreibweise wird ausgeschrieben. Ohne Angabe gilt später Schwarz.
        if( $form->raw('background') === null ) {
            $form->data['background'] = null;
            return;
        }

        $color = $form->data['background'] = strtoupper($form->text('background') ?? '');

        if( !preg_match('/^#([A-F0-9]{6}|[A-F0-9]{3})$/D', $color) ) {
            $form->error(30);
        } elseif( strlen($color) === 4 ) {
            $form->data['background'] = preg_replace('/[A-F0-9]/', '$0$0', $color);
        }
    }

    private function watermark(
        FieldForm $form
    ): void
    {
        $isUsed = $form->flag('watermark');
        $current = $form->field?->watermarkFile;

        $form->data['watermarkFile'] = $isUsed ? $current : null;
        $form->option('watermarkX', ['center', 'left', 'right'], 'center');
        $form->option('watermarkY', ['bottom', 'middle', 'top'], 'middle');
        $unit = $form->option('watermarkDimensionMaxUnit', ['px'], 'percent');
        $padding = $form->data['watermarkPadding'] = $form->text('watermarkPadding') ?: null;
        $max = $form->data['watermarkDimensionMax'] = $form->text('watermarkDimensionMax') ?: null;

        if( !$isUsed ) {
            return;
        }

        $isWritable = is_dir(C_MEDIA_PATH) && is_writable(C_MEDIA_PATH);
        $upload = $form->watermark;

        if( !$isWritable ) {
            $form->error(33);
        } elseif( !$upload && ( $current === null || !file_exists(C_MEDIA_PATH . $current) ) ) {
            $form->error(76);
        } elseif( $upload && $upload['size'] > self::WATERMARK_SIZE ) {
            $form->error(74);
        } elseif( $upload && !in_array(self::extension($upload), self::WATERMARK_TYPES, true) ) {
            $form->error(75);
        }

        if( !$isWritable ) {
            $form->error(73);
        } elseif( $padding !== null && !is_numeric($padding) ) {
            $form->error(34);
        }

        if( $max !== null && $unit === 'px' && !is_numeric($max) ) {
            $form->error(35);
        } elseif( $max !== null && $unit === 'percent' && !FieldForm::isPercent($max) ) {
            $form->error(36);
        }
    }

    // Wasserzeichen ablegen bzw. entfernen und das Neuerzeugen beauftragen
    public function saved(
        int $id,
        FieldForm $form,
        FieldRepository $fields,
        int $ugcId
    ): void
    {
        if( $form->isSystem() ) {
            return;
        }

        $current = $form->field?->watermarkFile;
        $file = $current;

        if( !$form->data['watermark'] ) {
            $file = null;
        } elseif( $form->watermark ) {
            $file = self::store($id, $form, $fields->clientId);
        }

        if( $file !== $current ) {
            cbFileDeleteLater($current);
            $fields->update($id, ['watermarkFile' => $file]);
        }

        if( $form->data['rebuild'] )
        {
            $fields->insertJob($id, $form->containerId);

            // Die Ansicht des Felds öffnet danach ein Fenster, das die Thumbnails Schritt für Schritt erzeugt
            cbTransactionAfterCommit(function() use ( $id, $form ): void {
                $_SESSION['rebuildThumbnail'][$form->containerId][$id] = 1;
            });
        }
    }

    // Rückgabe: Pfad der hochgeladenen Datei unterhalb von C_MEDIA_PATH
    private static function store(
        int $id,
        FieldForm $form,
        int $clientId
    ): string
    {
        $directory = $clientId .'/'. $form->containerId;
        $path = $directory .'/watermark_'. $id .'_'. bin2hex(random_bytes(10)) .'.'. self::extension($form->watermark);

        if( !is_dir(C_MEDIA_PATH . $directory) ) {
            mkdir(C_MEDIA_PATH . $directory, 0777, true);
        }

        cbFileBeforeWrite($path);

        if( !move_uploaded_file($form->watermark['tmp_name'], C_MEDIA_PATH . $path) ) {
            throw new RuntimeException("Wasserzeichen konnte nicht gespeichert werden: $path");
        }

        return $path;
    }

    private static function extension(
        array $upload
    ): string
    {
        return strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION));
    }
}
