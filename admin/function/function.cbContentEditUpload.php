<?php

include_once C_BACKEND_PATH .'function/function.cbImageSize.php';

/* Bearbeiten-Maske: Upload */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditUpload(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    $data = '';

    // Nur Lesezugriff
    if( !is_null($field['readonly']) ) {
        $data .= cbContentEditUploadRead($context, $fieldId, $value);
    }

    // Feld bearbeitbar
    else {
        $data .= cbContentEditUploadInput($context, $fieldId, $value);
    }

    return $data;
}



// Pfad der gespeicherten Datei, null = keine vorhanden. Eine gerade abgeschickte Datei steht als Array im Wert und ist noch
// nicht gespeichert.
function cbContentEditUploadPath(
    array $value  # Inhalt und Meldungen des Feldes
): ?string
{
    $file = $value['content'] ?? null;

    return is_string($file) && $file !== '' && is_file(C_MEDIA_PATH . $file) ? C_MEDIA_PATH . $file : null;
}



// Nur Lesezugriff
function cbContentEditUploadRead(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    if( empty($value['content']) ) {
        return '';
    }

    $filePath = cbContentEditUploadPath($value);

    if( is_null($filePath) ) {
        $html = '<p>'. cbHtml($context['lang']['content']['fileNotFound']) .'</p>';
    }

    // Kein Bild
    elseif( cbImageSize($filePath) === false ) {
        $name = pathinfo($filePath, PATHINFO_BASENAME);
        $html = '<p><a href="'. C_MEDIA_URL . $value['content'] .'" download="'. $name .'" target="_blank">'. $name .'</a></p>';
    }

    // Bild, auf Wunsch mit Fokuspunkt
    else
    {
        $imageHash = substr(md5(serialize($context['path'] . $context['postId'] . $fieldId)), 0, 7);
        $circle = '';

        if( preg_match('/^(100|[1-9]?[0-9])\/(100|[1-9]?[0-9])$/', $value['focus'] ?? '', $focus) ) {
            $circle = '<div class="circle notDraggable" id="_circle_'. $imageHash .'" style="left: '. $focus[1] .'%; top: '. $focus[2] .'%;"></div>';
        }

        $html = '<div class="card-image"><span id="_image_'. $imageHash .'"><i><img src="'. C_MEDIA_URL . $value['content'] .'" alt=""></i>'. $circle .'</span></div>';
    }

    return '                                                <div class="card-plaintext">'. $html ."</div>\n";
}



// Feld bearbeitbar: vorhandene Datei und Auswahl einer neuen
function cbContentEditUploadInput(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['hash' => $hash, 'inputName' => $inputName] = $context;
    $data = '';

    $filePath = cbContentEditUploadPath($value);

    // Datei vorhanden
    if( !is_null($filePath) )
    {
        // Rahmen, das Bild oder der Link schließt ihn
        $data .= '                                                <div class="card-plaintext">'."\n";

        // Datei auslesen
        $file = pathinfo($filePath);

        // Handelt es sich um ein Bild?
        if( cbImageSize($filePath) !== false )
        {
            $data .= cbContentEditUploadImage($context, $fieldId, $value);
        }

        // Kein Bild
        else
        {
            $data .= '                                                    <p><a href="'. C_MEDIA_URL . $value['content'] .'" xdownload="'. $file['basename'] .'" target="_blank">'. $file['basename'] ."</a></p>
                                                </div>\n";
        }

        $data .= cbContentEditUploadOptions($context, $fieldId, $value, $filePath);
    }

    $data .= '                                                <div class="dropzone"'. cbPart('dropzone') .'>
                                                    <div class="file-select-link">
                                                        <span class="default-text">Dateien hierher ziehen oder hier klicken zum Auswählen.</span>
                                                        <div class="file-list">
                                                            <div class="file-item">
                                                                <span class="file-name"></span>
                                                                <button type="button" class="remove-file-button">Entfernen</button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <input type="file" class="file-input" name="'. $inputName .'[file]" id="_'. $hash .'" style="display: none;" aria-hidden="true">
                                                </div>'."\n";

    return $data;
}



// Bild mit Fokuspunkt
function cbContentEditUploadImage(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['postId' => $postId, 'path' => $path, 'inputName' => $inputName] = $context;
    $imageHash = substr(md5(serialize($path . $postId . $fieldId)), 0, 7);
    $data = '                                                    <div class="card-image" id="_file_'. $imageHash .'"'. cbPart('focusPoint', ['remove' => $context['lang']['aria']['focusRemove']]) .'>
                                                        <span id="_image_'. $imageHash .'">
                                                            <i><img src="'. C_MEDIA_URL . $value['content'] .'" alt=""></i>'."\n";

    // Fokuspunkt
    if( isset($value['focus']) && preg_match('/^(100|[1-9]?[0-9])\/(100|[1-9]?[0-9])$/', $value['focus']) )
    {
        $focus = explode('/', $value['focus']);
        $data .= '                                                            <div class="circle" id="_circle_'. $imageHash .'" style="left: '. $focus[0] .'%; top: '. $focus[1] .'%;"><button type="button" aria-label="'. cbHtml($context['lang']['aria']['focusRemove']) .'"></button></div>'."\n";
    }

    $data .= '                                                        </span>
                                                        <input class="hidden" id="_coordinates_'. $imageHash .'" name="'. $inputName .'[focus]" type="hidden" value="';

    if( isset($value['focus']) && preg_match('/^(100|[1-9]?[0-9])\/(100|[1-9]?[0-9])$/', $value['focus']) ) {
        $data .= $value['focus'];
    }

    $data .= '">
                                                    </div>
                                                </div>'."\n";

    return $data;
}



// Umbenennen, Thumbnails neu erzeugen, neuer Pfad, löschen
function cbContentEditUploadOptions(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $value,         # Inhalt und Meldungen des Feldes
    string $filePath      # Pfad der vorhandenen Datei
): string
{
    ['lang' => $lang, 'path' => $path, 'inputName' => $inputName] = $context;
    $data = '';

    $file = pathinfo($filePath);

    $data .= '                                                <div class="card-content-group">
                                                    <input id="_'. substr(md5(serialize($path . $fieldId .'filename')), 0, 8) .'" name="'. $inputName .'[rename]" class="form-input';

    if( isset($value['errorCode']) && in_array( $value['errorCode'], [48, 55, 56, 57] ) ) {
        $data .= ' error';
    }

    $data .= '" type="text" value="';

    if( !isset($value['errorCode']) || $value['errorCode'] != 55 ) {
        $data .= cbHtml($file['filename']);
    }

    $data .= '">
                                                    <label for="_'. substr(md5(serialize($path . $fieldId .'filename')), 0, 8) .'" class="card-content-group-suffix">.'. $file['extension'] .'</label>
                                                </div>
                                                <div class="card-content-checkbox">'."\n";

    // Option zum neu erzeugen von Thumbnails nur für Bilder
    if( cbImageSize($filePath) !== false )
    {
        $data .= '                                                    <label for="_'. substr(md5(serialize($path . $fieldId .'rebuild')), 0, 8) .'">
                                                        <input class="form-checkbox" id="_'. substr(md5(serialize($path . $fieldId .'rebuild')), 0, 8) .'" name="'. $inputName .'[rebuild]" type="checkbox" value="1"';

        if( isset($value['rebuild']) && $value['rebuild'] == 1 ) {
            $data .= ' checked';
        }

        $data .= '>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($lang['label']['rebuildThumbnail']) .'</span></span>
                                                    </label>'."\n";
    }

    $data .= '                                                    <label for="_'. substr(md5(serialize($path . $fieldId .'newPath')), 0, 8) .'">
                                                        <input class="form-checkbox" id="_'. substr(md5(serialize($path . $fieldId .'newPath')), 0, 8) .'" name="'. $inputName .'[newPath]" type="checkbox" value="1"';

    if( isset($value['newPath']) && $value['newPath'] == 1 ) {
        $data .= ' checked';
    }

    $data .= '>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($lang['label']['newPath']) .'</span></span>
                                                    </label>
                                                    <label for="_'. substr(md5(serialize($path . $fieldId .'delete')), 0, 8) .'">
                                                        <input class="form-checkbox" id="_'. substr(md5(serialize($path . $fieldId .'delete')), 0, 8) .'" name="'. $inputName .'[delete]" type="checkbox" value="1"';

    if( isset($value['delete']) && $value['delete'] == 1 ) {
        $data .= ' checked';
    }

    $data .= '>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($lang['label']['delete']) .'</span></span>
                                                    </label>
                                                </div>'."\n";

    return $data;
}

?>
