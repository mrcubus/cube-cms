<?php

/* Inhalt vor dem Speichern validieren */

// Prüft den Wert eines Feldes. Je Feldtyp gibt es function.cbValidateField<Typ>.php.
// Neuer Feldtyp: Datei anlegen und in cbValidateFieldFunction() ergänzen.
// Die Ergebnisse vergleicht _dev/tests/validatefield.php mit validatefield.txt.
//
// Rückgabe: ['content' => Wert, wie er gespeichert wird], bei einem Fehler zusätzlich 'error' => true, 'errorCode' und
// 'errorMsg' (bei Absätzen ein Array aller Meldungen). URL-Felder liefern dazu 'url', Uploads 'rename', 'rebuild',
// 'newPath', 'delete' und 'focus'. Felder ohne Eingabe: [].
function cbValidateField(
    array $lang,        # Sprachdatei
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    array $paramArray,  # URL-Parameter
    array $field,       # Einstellungen des Feldes
    mixed $value,       # Wert(e)
    mixed $filesArray,  # Hochgeladene FILES
    array $container,   # Einstellungen des Containers
    mixed $postId,      # Post-ID
    &$urlArray,         # Array mit Werten für URLs
    &$uniqueArray       # Array mit eindeutigen Werten für ein Feld
): array
{
    $function = cbValidateFieldFunction($field);

    if( is_null($function) ) {
        return [];
    }

    // Umgebung für die Funktion des Feldtyps
    $context = [
        'lang' => $lang,
        'pdo' => $pdo,
        'permission' => $permission,
        'param' => $paramArray,
        'files' => $filesArray,
        'container' => $container,
        'postId' => $postId,
        'urlArray' => &$urlArray,       # Referenz: Absätze tragen ihre Werte ein
        'uniqueArray' => &$uniqueArray  # Referenz: Absätze tragen ihre Werte ein
    ];

    include_once(__DIR__ .'/function.'. $function .'.php');
    return $function($context, $field, $value);
}



/* Funktion eines Feldtyps, null = Feld ohne Eingabe */

function cbValidateFieldFunction( array $field ): ?string
{
    return match( $field['type'] ) {
        'link', 'relation' => match( true ) {
            $field['mode'] != 'embed' => 'cbValidateFieldLinks',
            $field['type'] == 'relation' => 'cbValidateFieldEmbed',
            default => null
        },
        'checkbox', 'coordinates', 'date', 'float', 'integer', 'password', 'select', 'text', 'upload' => 'cbValidateField'. ucfirst($field['type']),
        default => null
    };
}

?>
