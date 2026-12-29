<?php

include_once C_BACKEND_PATH .'function/function.cbImageSize.php';

/* Lesen-Ansicht: Upload und Thumbnail */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewUpload(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    $lang = $context['lang'];
    $file = $value['content'] ?? '';

    if( trim($file) == '' ) {
        return '';
    }

    if( !file_exists(C_MEDIA_PATH . $file) ) {
        return '<div class="card-plaintext"><p>'. $lang['content']['fileNotFound'] .'</p></div>';
    }

    $size = cbImageSize(C_MEDIA_PATH . $file);

    // Kein Bild
    if( $size === false )
    {
        return '                                                <div class="card-plaintext">
                                                    <p><a href="'. C_MEDIA_URL . $file .'" target="_blank">'. cbHtml(pathinfo($file, PATHINFO_FILENAME)) . ( pathinfo($file, PATHINFO_EXTENSION) != '' ? '.'. pathinfo($file, PATHINFO_EXTENSION) : '' ) ."</a></p>
                                                </div>\n";
    }

    [$width, $height] = array_map(fn($pixels) => number_format( $pixels, 0, $lang['decPoint'], $lang['thousandsSep'] ), [$size[0], $size[1]]);

    $data = '                                                <div class="card-thumbnail">
                                                    <img src="'. C_MEDIA_URL . $file .'" alt="">
                                                    <div class="size"><span>'. $width .' &times; '. $height ."</span></div>\n";

    // Fokuspunkt
    if( $field['type'] == 'upload' && preg_match('/^(100|[1-9]?[0-9])\/(100|[1-9]?[0-9])$/', $value['focus'] ?? '', $focus) ) {
        $data .= '                                                    <div class="circle" style="left: '. $focus[1] .'%; top: '. $focus[2] .'%;"></div>'."\n";
    }

    return $data ."                                                </div>\n";
}

?>
