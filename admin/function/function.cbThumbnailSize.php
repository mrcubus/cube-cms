<?php

/* Maße eines Thumbnails und Ausschnitt des Ausgangsbilds */

// Rückgabe: ['width', 'height', 'crop' => ['x', 'y', 'width', 'height'], 'place' => ['x', 'y', 'width', 'height']]
// width, height = Maße des Thumbnails
// crop  = Teil des Ausgangsbilds, der gezeigt wird, null = das ganze Bild
// place = Fläche des Thumbnails, die er einnimmt, null = alles. Der Rest bekommt die Hintergrundfarbe.
function cbThumbnailSize(
    array $settings,     # mode, width, height, keepratio und upscale des Felds
    int $sourceWidth,    # Breite des Ausgangsbilds
    int $sourceHeight,   # Höhe des Ausgangsbilds
    ?string $focus       # Fokuspunkt „x/y“ in Prozent, null = Mitte
): array
{
    // Mit nur einer Vorgabe steht kein Seitenverhältnis fest: Das Bild behält seines
    $isOpen = !$settings['width'] || !$settings['height'];

    if( $settings['mode'] == 'crop' && !$isOpen ) {
        return cbThumbnailSizeCrop($settings, $sourceWidth, $sourceHeight, $focus);
    }

    if( $settings['mode'] == 'fill' && !$isOpen ) {
        return cbThumbnailSizeFill($settings, $sourceWidth, $sourceHeight);
    }

    if( !in_array($settings['mode'], ['crop', 'fill', 'scale'], true) ) {
        throw new UnexpectedValueException('Unbekannte Art der Vorschaubilder: '. $settings['mode']);
    }

    [$width, $height] = $settings['keepratio'] == 1 || $isOpen
        ? cbThumbnailSizeFit($settings['width'] ?: null, $settings['height'] ?: null, $sourceWidth / $sourceHeight)
        : [$settings['width'], $settings['height']];

    // Kleine Bilder behalten ihre Größe
    if( !$settings['upscale'] && ( $width > $sourceWidth || $height > $sourceHeight ) ) {
        [$width, $height] = [$sourceWidth, $sourceHeight];
    }

    return ['width' => (int)$width, 'height' => (int)$height, 'crop' => null, 'place' => null];
}



// In die Vorgabe einpassen, ohne das Seitenverhältnis zu ändern. Rückgabe: [Breite, Höhe], mindestens 1
function cbThumbnailSizeFit(
    ?int $maxWidth,   # Höchste Breite, null = beliebig
    ?int $maxHeight,  # Höchste Höhe, null = beliebig
    float $ratio      # Seitenverhältnis des Ausgangsbilds
): array
{
    // Begrenzt die Höhe oder die Breite?
    if( $maxWidth === null || ( $maxHeight !== null && $maxWidth / $maxHeight > $ratio ) ) {
        return [max(1, (int)floor($maxHeight * $ratio)), $maxHeight];
    }

    if( $maxHeight !== null && $maxWidth / $maxHeight == $ratio ) {
        return [$maxWidth, $maxHeight];
    }

    return [$maxWidth, max(1, (int)floor($maxWidth / $ratio))];
}



// Ausfüllen: das ganze Bild mittig auf einer Fläche mit genau den eingestellten Maßen
function cbThumbnailSizeFill(
    array $settings,   # width, height und upscale des Felds
    int $sourceWidth,  # Breite des Ausgangsbilds
    int $sourceHeight  # Höhe des Ausgangsbilds
): array
{
    [$width, $height] = [(int)$settings['width'], (int)$settings['height']];

    // Kleine Bilder behalten ihre Größe
    [$placeWidth, $placeHeight] = !$settings['upscale'] && $sourceWidth <= $width && $sourceHeight <= $height
        ? [$sourceWidth, $sourceHeight]
        : cbThumbnailSizeFit($width, $height, $sourceWidth / $sourceHeight);

    return ['width' => $width, 'height' => $height, 'crop' => null, 'place' => [
        'x' => intdiv($width - $placeWidth, 2),
        'y' => intdiv($height - $placeHeight, 2),
        'width' => $placeWidth,
        'height' => $placeHeight
    ]];
}



function cbThumbnailSizeCrop(
    array $settings,    # width, height und upscale des Felds
    int $sourceWidth,   # Breite des Ausgangsbilds
    int $sourceHeight,  # Höhe des Ausgangsbilds
    ?string $focus      # Fokuspunkt
): array
{
    [$width, $height] = [$settings['width'], $settings['height']];
    [$focusX, $focusY] = $focus !== null ? explode('/', $focus) : [50, 50];
    $crop = ['x' => 0, 'y' => 0, 'width' => $sourceWidth, 'height' => $sourceHeight];

    // Thumbnail breiter als das Ausgangsbild: oben und unten abschneiden, sonst an den Seiten
    if( $width / $height > $sourceWidth / $sourceHeight ) {
        $crop['height'] = max(1, (int)floor($sourceWidth / $width * $height));
        $crop['y'] = cbThumbnailSizeOffset($sourceHeight, $crop['height'], $focusY);
    } else {
        $crop['width'] = max(1, (int)floor($sourceHeight / $height * $width));
        $crop['x'] = cbThumbnailSizeOffset($sourceWidth, $crop['width'], $focusX);
    }

    // Kleine Bilder werden nicht vergrößert: Das Thumbnail ist so groß wie der Ausschnitt
    if( !$settings['upscale'] && ( $width > $sourceWidth || $height > $sourceHeight ) ) {
        [$width, $height] = [$crop['width'], $crop['height']];
    }

    return ['width' => (int)$width, 'height' => (int)$height, 'crop' => $crop, 'place' => null];
}



// Beginn des Ausschnitts: möglichst mittig um den Fokuspunkt, aber nie über den Rand hinaus
function cbThumbnailSizeOffset(
    int $length,          # Breite oder Höhe des Ausgangsbilds
    int $cropLength,      # Breite oder Höhe des Ausschnitts
    float|string $focus   # Fokuspunkt in Prozent
): int
{
    $center = floor($length * $focus / 100);

    if( $center + $cropLength / 2 > $length ) {
        return $length - $cropLength;
    }

    return (int)max(0, floor($center - $cropLength / 2));
}

?>
