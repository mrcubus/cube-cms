<?php

/* Thumbnail als Datei schreiben, mit Imagick oder GD */

function cbThumbnailWrite(
    string $sourcePath,  # Vollständiger Pfad des Ausgangsbilds
    int $sourceType,     # Art des Ausgangsbilds (IMAGETYPE_...)
    array $size,         # Rückgabe von cbThumbnailSize()
    ?array $watermark,   # Rückgabe von cbThumbnailWatermarkPlace()
    array $settings,     # filetype, quality und background des Felds
    string $path         # Pfad des Thumbnails
): void
{
    if( extension_loaded('imagick') ) {
        cbThumbnailWriteImagick($sourcePath, $sourceType, $size, $watermark, $settings, $path);
    } else {
        cbThumbnailWriteGd($sourcePath, $sourceType, $size, $watermark, $settings, $path);
    }
}



function cbThumbnailWriteImagick(
    string $sourcePath,
    int $sourceType,
    array $size,
    ?array $watermark,
    array $settings,
    string $path
): void
{
    $image = new Imagick($sourcePath);

    if( $size['crop'] ) {
        $image->cropImage($size['crop']['width'], $size['crop']['height'], $size['crop']['x'], $size['crop']['y']);
    }

    $place = $size['place'] ?? ['x' => 0, 'y' => 0, 'width' => $size['width'], 'height' => $size['height']];
    $image->resizeImage($place['width'], $place['height'], Imagick::FILTER_LANCZOS, 1);

    // Rest der Fläche mit der Hintergrundfarbe füllen
    if( $size['place'] )
    {
        $canvas = new Imagick();
        $canvas->newImage($size['width'], $size['height'], new ImagickPixel($settings['background'] ?: '#000000'));
        $canvas->compositeImage($image, Imagick::COMPOSITE_OVER, $place['x'], $place['y']);
        $image->clear();
        $image = $canvas;
    }

    // Qualität, außer bei WebP
    $isWebp = empty($settings['filetype']) ? $sourceType === IMAGETYPE_WEBP : $settings['filetype'] === 'webp';

    if( !$isWebp && $settings['quality'] >= 1 && $settings['quality'] <= 100 ) {
        $image->setImageCompressionQuality((int)$settings['quality']);
    }

    $image->setImageFormat(pathinfo($path, PATHINFO_EXTENSION));

    if( $watermark !== null )
    {
        $mark = new Imagick(C_MEDIA_PATH . $watermark['file']);
        $mark->resizeImage($watermark['width'], $watermark['height'], Imagick::FILTER_LANCZOS, 1);
        $image->compositeImage($mark, Imagick::COMPOSITE_OVER, $watermark['x'], $watermark['y']);
        $mark->clear();
    }

    $image->writeImage(C_MEDIA_PATH . $path);
    $image->clear();
}



function cbThumbnailWriteGd(
    string $sourcePath,
    int $sourceType,
    array $size,
    ?array $watermark,
    array $settings,
    string $path
): void
{
    $source = cbThumbnailLoadGd($sourcePath, $sourceType);
    $crop = $size['crop'] ?? ['x' => 0, 'y' => 0, 'width' => imagesx($source), 'height' => imagesy($source)];
    $place = $size['place'] ?? ['x' => 0, 'y' => 0, 'width' => $size['width'], 'height' => $size['height']];

    // Die Hintergrundfarbe zeigt sich neben dem Bild und an durchsichtigen Stellen, ohne Angabe gilt Schwarz
    $image = imagecreatetruecolor($size['width'], $size['height']);
    imagefill($image, 0, 0, imagecolorallocate($image, ...sscanf($settings['background'] ?: '#000000', '#%02x%02x%02x')));
    imagecopyresampled($image, $source, $place['x'], $place['y'], $crop['x'], $crop['y'], $place['width'], $place['height'], $crop['width'], $crop['height']);

    if( $watermark !== null ) {
        cbThumbnailWatermarkGd($image, $watermark);
    }

    $quality = $settings['quality'] ?? 80;
    $filetype = $settings['filetype'] ?: [IMAGETYPE_GIF => 'gif', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$sourceType];

    match( $filetype ) {
        'gif' => imagegif($image, C_MEDIA_PATH . $path),
        'jpg' => imagejpeg($image, C_MEDIA_PATH . $path, $quality),
        'png' => imagepng($image, C_MEDIA_PATH . $path, -1, PNG_ALL_FILTERS),
        'webp' => imagewebp($image, C_MEDIA_PATH . $path, $quality)
    };
}



function cbThumbnailLoadGd(
    string $path,  # Vollständiger Pfad
    int $type      # Art des Bilds (IMAGETYPE_...)
): GdImage
{
    $image = match( $type ) {
        IMAGETYPE_GIF => imagecreatefromgif($path),
        IMAGETYPE_JPEG => imagecreatefromjpeg($path),
        IMAGETYPE_PNG => imagecreatefrompng($path),
        IMAGETYPE_WEBP => imagecreatefromwebp($path),
        default => throw new UnexpectedValueException('Bildformat wird nicht unterstützt: '. image_type_to_mime_type($type))
    };

    return $image ?: throw new UnexpectedValueException('Bild ist beschädigt: '. basename($path));
}



function cbThumbnailWatermarkGd(
    GdImage $image,   # Thumbnail
    array $watermark  # Rückgabe von cbThumbnailWatermarkPlace()
): void
{
    $path = C_MEDIA_PATH . $watermark['file'];
    $source = cbThumbnailLoadGd($path, getimagesize($path)[2]);

    // Durchsichtig anlegen, damit die Transparenz des Wasserzeichens erhalten bleibt
    $mark = imagecreatetruecolor($watermark['width'], $watermark['height']);
    imagealphablending($mark, false);
    imagesavealpha($mark, true);
    imagefill($mark, 0, 0, imagecolorallocatealpha($mark, 0, 0, 0, 127));
    imagecopyresampled($mark, $source, 0, 0, 0, 0, $watermark['width'], $watermark['height'], imagesx($source), imagesy($source));

    imagecopy($image, $mark, $watermark['x'], $watermark['y'], 0, 0, $watermark['width'], $watermark['height']);
}

?>
