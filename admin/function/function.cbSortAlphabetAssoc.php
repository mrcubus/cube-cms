<?php

/* Assoziativen Array (z.B. Länder, Sprachen) alphabetisch sortieren */

function cbSortAlphabetAssoc(
    array $array,
    string $field,
    string $order='asc'
)
{
    if( !empty($array) )
    {
        // Sonderzeichen suchen und ersetzen
        $search   = ['Å', 'Ä',  'ä',  'Ö',  'ö',  'Ü',  'ü',  'ß',  '-', 'Ç', 'é', 'â', 'à', 'å', 'ç', 'ê', 'ë', 'è', 'ï', 'î', 'ì', 'Å', 'É', 'æ', 'Æ', 'ô', 'ò', 'û', 'ù', 'ÿ', 'á', 'í', 'ó', 'ú', 'ñ', 'Ñ', 'Á', 'Â', 'À', 'ã', 'Ã', 'Ð', 'Ê', 'Ë', 'È', 'Í', 'Î', 'Ï', 'Ì', 'Ó', 'Ô', 'Ò', 'õ', 'Õ', 'Ú', 'Û', 'Ù', 'ý', 'Ý'];
        $replace  = ['A', 'Ae', 'ae', 'Oe', 'oe', 'Ue', 'ue', 'ss', ' ', 'c', 'e', 'a', 'a', 'a', 'c', 'e', 'e', 'e', 'i', 'i', 'i', 'a', 'e', 'ae', 'ae', 'o', 'o', 'u', 'u', 'y', 'a', 'i', 'o', 'u', 'n', 'n', 'a', 'a', 'a', 'a', 'a', 'd', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'y', 'y'];

        // Neuen Array erstellen mit den ersetzten Werten
        $modified = [];
        foreach( $array as $key => $values ) {
            $modified[$key] = [
                'containerId' => $values['containerId'],
                'parentId' => $values['parentId'],
                'title' => strtolower( str_replace( $search, $replace, ( is_null($values['title']) ? '' : $values['title'] ) ) )
            ];
        }

        // Array in passender Reihenfolge sortieren
        if( $order == 'asc' ) {
            uasort($modified, function ($a, $b) use ($field) { return strcasecmp($a[$field], $b[$field]); });
        } else {
            uasort($modified, function ($a, $b) use ($field) { return strcasecmp($b[$field], $a[$field]); });
        }

        // Alten Array mit modifiziertem Array zusammensetzen
        $return = [];
        foreach( $modified as $key => $value ) {
            $return[$key] = $array[$key];
        }

        return $return;
    }
    else
    {
        return $array;
    }
}

?>