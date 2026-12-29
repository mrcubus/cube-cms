<?php

/* Dateiname von Sonderzeichen säubern */

function cbCleanString(
    $value,
    $allowSlash = null
)
{
    if( is_null($value) || trim($value) == '' ) {
        return '';
    }

    // Alle Sonderzeichen suchen und ersetzen
    $search   = ['_', '--', ' ', 'Å', 'Ä',  'ä',  'Ö',  'ö',  'Ü',  'ü',  'ß',  'Ç', 'é', 'â', 'à', 'å', 'ç', 'ê', 'ë', 'è', 'ï', 'î', 'ì', 'Å', 'É', 'æ', 'Æ', 'ô', 'ò', 'û', 'ù', 'ÿ', 'á', 'í', 'ó', 'ú', 'ñ', 'Ñ', 'Á', 'Â', 'À', 'ã', 'Ã', 'Ð', 'Ê', 'Ë', 'È', 'Í', 'Î', 'Ï', 'Ì', 'Ó', 'Ô', 'Ò', 'õ', 'Õ', 'Ú', 'Û', 'Ù', 'ý', 'Ý'];
    $replace  = ['-', '-', '-', 'A', 'Ae', 'ae', 'Oe', 'oe', 'Ue', 'ue', 'ss', 'c', 'e', 'a', 'a', 'a', 'c', 'e', 'e', 'e', 'i', 'i', 'i', 'a', 'e', 'ae', 'ae', 'o', 'o', 'u', 'u', 'y', 'a', 'i', 'o', 'u', 'n', 'n', 'a', 'a', 'a', 'a', 'a', 'd', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'y', 'y'];

    // Sonderzeichen umwandeln und in Kleinbuchstaben konvertieren
    $value = strtolower( str_replace($search, $replace, $value) );

    // Erlaube nur Buchstaben, Zahlen, Bindestriche und ggf. Slashes
    $pattern = $allowSlash ? '/[^a-z0-9\-\/]/' : '/[^a-z0-9\-]/';
    $value = preg_replace($pattern, '', $value);

    // Entferne aufeinanderfolgende Bindestriche
    $value = preg_replace('/-+/', '-', $value);

    // Entferne aufeinanderfolgende Slashes, wenn erlaubt
    if( $allowSlash ) {
        $value = preg_replace('/\/+/', '/', $value);
    }

    // Wenn Slash erlaubt ist, verhindere Bindestriche vor und nach einem Slash
    if( $allowSlash ) {
        $value = preg_replace('/-\/|\/-/', '/', $value);
    }

    // Entferne führende und abschließende Bindestriche oder Slashes
    $value = trim($value, '-/');

    return $value;
}

?>