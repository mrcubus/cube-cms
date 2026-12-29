<?php

include_once C_BACKEND_PATH .'function/function.cbImageSize.php';

/* Wasserzeichen eines Thumbnail-Felds */

// Rückgabe: ['file', 'width', 'height', 'x', 'y', 'padding', 'max', 'maxUnit'], null = kein Wasserzeichen
function cbThumbnailWatermark(
    PDO $pdo,       # DB-Verbindung
    int $clientId,  # Mandant
    int $fieldId    # Feld-ID
): ?array
{
    try {
        $sql = "SELECT `watermarkFile` AS `file`, `watermarkX` AS `x`, `watermarkY` AS `y`, `watermarkPadding` AS `padding`, `watermarkDimensionMax` AS `max`, `watermarkDimensionMaxUnit` AS `maxUnit` FROM `". C_TABLEPREFIX ."fields` WHERE `clientId` = :clientId AND `id` = :fieldId AND `type` = 'thumbnail' AND `watermark` = 1 LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':clientId' => $clientId, ':fieldId' => $fieldId]);
        $watermark = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        // Das Thumbnail entsteht dann ohne Wasserzeichen
        error_log('PDO error cbThumbnailWatermark: ' . $e->getMessage());
        return null;
    }

    if( !$watermark || !is_file(C_MEDIA_PATH . $watermark['file']) ) {
        return null;
    }

    $dimensions = @cbImageSize(C_MEDIA_PATH . $watermark['file']);

    if( !$dimensions ) {
        error_log('cbThumbnailWatermark: Feld '. $fieldId .': Das Wasserzeichen ist kein Bild');
        return null;
    }

    [$watermark['width'], $watermark['height']] = $dimensions;

    return $watermark;
}



// Größe und Position auf dem Thumbnail. Rückgabe: ['file', 'width', 'height', 'x', 'y'], null = kein Platz
function cbThumbnailWatermarkPlace(
    array $watermark,  # Rückgabe von cbThumbnailWatermark()
    int $width,        # Breite des Thumbnails
    int $height        # Höhe des Thumbnails
): ?array
{
    $padding = (int)$watermark['padding'];
    [$markWidth, $markHeight] = [$watermark['width'], $watermark['height']];

    if( $watermark['max'] !== null )
    {
        // Platz innerhalb des Abstands
        [$maxWidth, $maxHeight] = [$width - $padding * 2, $height - $padding * 2];
        $isPercent = $watermark['maxUnit'] == 'percent';

        if( $isPercent ) {
            $maxWidth = floor($maxWidth / 100 * $watermark['max']);
            $maxHeight = floor($maxHeight / 100 * $watermark['max']);
        }

        if( $maxWidth < 1 || $maxHeight < 1 ) {
            return null;
        }

        $ratio = $markWidth / $markHeight;

        // Die Seite, die zuerst anstößt, bestimmt die Größe
        if( $ratio > $maxWidth / $maxHeight ) {
            $markWidth = $isPercent ? $maxWidth : $watermark['max'];
            $markHeight = floor($markWidth / $ratio);
        } else {
            $markHeight = $isPercent ? $maxHeight : $watermark['max'];
            $markWidth = floor($markHeight * $ratio);
        }
    }

    if( $markWidth < 1 || $markHeight < 1 ) {
        return null;
    }

    $x = $y = $padding;

    if( $watermark['x'] == 'center' && $width - $markWidth - $padding > 0 ) {
        $x = floor(( $width - $markWidth ) / 2);
    } elseif( $watermark['x'] == 'right' && $width - $markWidth + $padding > 0 ) {
        $x = $width - $markWidth - $padding;
    }

    if( $watermark['y'] == 'middle' && $height - $markHeight + $padding > 0 ) {
        $y = floor(( $height - $markHeight ) / 2);
    } elseif( $watermark['y'] == 'bottom' && $height - $markHeight + $padding > 0 ) {
        $y = $height - $markHeight - $padding;
    }

    return ['file' => $watermark['file'], 'width' => (int)$markWidth, 'height' => (int)$markHeight, 'x' => (int)$x, 'y' => (int)$y];
}

?>
