<?php

/* Bearbeiten-Maske: Passwort */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditPassword(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['lang' => $lang, 'postId' => $postId, 'path' => $path, 'hash' => $hash] = $context;
    $data = '';

    // Nur Lesezugriff
    if( !is_null($field['readonly']) )
    {
        if( isset($value['content']) && trim($value['content']) != '' ) {
            $data .= '                                                <div class="card-plaintext">
                                                    <p>**********</p>
                                                </div>'."\n";
        }
    }

    // Feld bearbeitbar
    else
    {
        // Das gespeicherte Passwort steht nie im Formular. Nach einem Eingabefehler, in einer
        // Arbeitskopie oder beim Wiederherstellen einer Version ist nur die noch nicht
        // gespeicherte Änderung vorbelegt (siehe cbPasswordInput)
        $password = $value['password'] ?? [
            'stored' => is_numeric($postId) && (string)( $value['content'] ?? '' ) !== '',
            'new' => '',
            'delete' => false
        ];
        $passwordName = 'content'. ( !empty($path) ? cbContentPath($path) : '' ) .'['. $fieldId .']';
        $passwordId = '_'. $hash;

        $data .= '                                                <div class="card-content-group">
                                                    <input class="form-input" name="'. $passwordName .'[new]" id="'. $passwordId .'" style="width: '. cbHtml($field['width']) . ( ( $field['widthUnit'] == 'px' ) ? 'px' : '%' ) .'" type="password" value="'. cbHtml($password['new']) .'" autocomplete="new-password"'. ( $password['stored'] ? ' placeholder="'. cbHtml($lang['label']['passwordKeep']) .'"' : '' ) .'>
                                                    <span class="card-content-group-text">
                                                        <button type="button" aria-pressed="false"'. cbPart('showPassword', ['id' => $passwordId]) .'>'. cbHtml($lang['aria']['passwordShow']) .'</button>
                                                    </span>
                                                </div>'."\n";

        // Löschen nur anbieten, wenn das Feld leer sein darf
        if(
            $password['stored'] &&
            $field['notEmpty'] != 1 &&
            is_null($field['lengthMin']) &&
            ( is_null($field['regex']) || preg_match($field['regex'], '') )
        ) {
            $data .= '                                                <div class="card-content-checkbox">
                                                    <label for="'. $passwordId .'-delete">
                                                        <input class="form-checkbox" type="checkbox" name="'. $passwordName .'[delete]" id="'. $passwordId .'-delete" value="1"'. ( $password['delete'] ? ' checked' : '' ) .'>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($lang['label']['passwordDelete']) .'</span></span>
                                                    </label>
                                                </div>'."\n";
        }
    }

    return $data;
}

?>
