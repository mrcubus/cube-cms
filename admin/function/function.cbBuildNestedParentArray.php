<?php

function cbBuildFlatParentArray($array)
{
    $flattened = [];

    foreach( $array as $key => $item )
    {
        // Add the current item with 'name', 'depth', and the original 'key' to the flattened array
        $flattened[$key]['depth'] = $item['depth'];

        if( isset($item['available']) ) {
            $flattened[$key]['available'] = $item['available'];
        }

        if( isset($item['checked']) ) {
            $flattened[$key]['checked'] = $item['checked'];
        }

        if( isset($item['default']) ) {
            $flattened[$key]['default'] = $item['default'];
        }

        if( isset($item['name']) ) {
            $flattened[$key]['name'] = $item['name'];
        }

        if( isset($item['selectable']) ) {
            $flattened[$key]['selectable'] = $item['selectable'];
        }

        if( isset($item['title']) ) {
            $flattened[$key]['title'] = $item['title'];
        }

        if( isset($item['type']) ) {
            $flattened[$key]['type'] = $item['type'];
        }

        // If the 'children' key exists, recursively flatten its content
        if (!empty($item['children'])) {
            $flattened += cbBuildFlatParentArray($item['children']);
        }
    }

    return $flattened;
}

function cbBuildNestedParentArray($flatArray, $lang, $removeId = null)
{
    $nestedArray = [];
    $itemMap = [];

    // Map erstellen, auf der jedes Element durch seine ID gekennzeichnet ist
    foreach( $flatArray as $item )
    {
        $id = $item['id'];
        unset($item['id']); // "id" aus Wert entfernen
        $item['children'] = [];
        $itemMap[$id] = $item;
    }

    /*
    // Verschachtelte Struktur erstellen
    foreach( $itemMap as $id => &$item )
    {
        if( !empty($item['parentId']) )
        {
            $parentId = $item['parentId'];

            // "parentId" aus Wert entfernen
            unset($item['parentId']);

            if (isset($itemMap[$parentId])) {
                $itemMap[$parentId]['children'][$id] = &$item;
            }
        }
        else
        {
            // "parentId" aus den Elementen der obersten Ebene entfernen
            unset($item['parentId']);
            $nestedArray[$id] = &$item;
        }
    }
    */

    //*
    foreach( $itemMap as $id => &$item )
    {
        $parentId = $item['parentId'] ?? null;

        // Prüfen: Hat es einen Vater UND existiert dieser Vater in unserem Map-Array?
        if( !empty($parentId) && isset($itemMap[$parentId]) )
        {
            $itemMap[$parentId]['children'][$id] = &$item;
        }
        else
        {
            // Wenn kein Vater da ist ODER der Vater nicht im Array existiert,
            // wird es als oberste Ebene behandelt.
            $nestedArray[$id] = &$item;
        }

        // Optional: parentId erst hier entfernen, falls du sie nicht mehr brauchst
        unset($item['parentId']);
    }
    // */



    // Add depth to each item
    cbAddDepth($nestedArray);

    // Collator einmalig außerhalb der uasort-Schleife erstellen (Performance!)
    $collator = null;
    if( class_exists('Collator') ) {
        $collator = new Collator($lang['collator'] ?? 'de_DE');
    }

    // Sort items alphabetically by 'name'
    cbSortItems($nestedArray, $collator);

    // Remove the specified item and its children
    if ( !is_null($removeId) ) {
        cbRemoveItem($nestedArray, $removeId);
    }

    return $nestedArray;
}

// Add depth to each item
function cbAddDepth(&$items, $depth = 0) {
    foreach ($items as &$item) {
        $item['depth'] = $depth;
        cbAddDepth($item['children'], $depth + 1);
    }
}

// Erste Ebene eines verschachtelten Array sortieren
function cbSortNestedParentArray(&$array, $field, $direction = 'asc')
{
    // Prüfen, ob die intl-Extension vorhanden ist
    $hasIntl = class_exists('Collator');

    // Collator instanziieren (Deutsch)
    $collator = $hasIntl ? new Collator('de_DE') : null;

    // Sonderzeichen zum Suchen und Ersetzen
    $search   = ['Å', 'Ä',  'ä',  'Ö',  'ö',  'Ü',  'ü',  'ß',  '-', 'Ç', 'é', 'â', 'à', 'å', 'ç', 'ê', 'ë', 'è', 'ï', 'î', 'ì', 'Å', 'É', 'æ', 'Æ', 'ô', 'ò', 'û', 'ù', 'ÿ', 'á', 'í', 'ó', 'ú', 'ñ', 'Ñ', 'Á', 'Â', 'À', 'ã', 'Ã', 'Ð', 'Ê', 'Ë', 'È', 'Í', 'Î', 'Ï', 'Ì', 'Ó', 'Ô', 'Ò', 'õ', 'Õ', 'Ú', 'Û', 'Ù', 'ý', 'Ý'];
    $replace  = ['A', 'Ae', 'ae', 'Oe', 'oe', 'Ue', 'ue', 'ss', ' ', 'c', 'e', 'a', 'a', 'a', 'c', 'e', 'e', 'e', 'i', 'i', 'i', 'a', 'e', 'ae', 'ae', 'o', 'o', 'u', 'u', 'y', 'a', 'i', 'o', 'u', 'n', 'n', 'a', 'a', 'a', 'a', 'a', 'd', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'y', 'y'];

    uasort($array, function ($a, $b) use ($field, $direction, $collator, $hasIntl, $search, $replace)
    {
        $valA = (string)($a[$field] ?? '');
        $valB = (string)($b[$field] ?? '');

        if ($hasIntl) {
            // intl-Extension vorhanden
            $comparison = $collator->compare($valA, $valB);
        } else {
            // intl-Extension nicht installiert, Fallback mit Sortierung
            $normA = str_ireplace($search, $replace, $valA);
            $normB = str_ireplace($search, $replace, $valB);
            $comparison = strnatcasecmp($normA, $normB);
        }

        return $direction === 'desc' ? -$comparison : $comparison;
    });

    // Rekursion für Kinder fortfahren
    foreach( $array as &$item ) {
        if( isset($item['children']) && is_array($item['children']) && !empty($item['children']) ) {
            cbSortNestedParentArray($item['children'], $field, $direction);
        }
    }
}

// Elemente alphabetisch nach "Name" sortieren, Keys erhalten.
// Standardmäßig wird die Sortierung der ersten Ebene nach "name" nicht erzwungen, nur wenn
// der Container explizit als hierarchischer Container gekennzeichnet ist
function cbSortItems(&$items, $collator, $isTopLevel = true)
{
    // Aktuelle Ebene sortieren, wenn es nicht die oberste Ebene ist
    if( !$isTopLevel )
    {
        // Aktuelle Ebene sortieren
        uasort($items, function ($a, $b) use ($collator)
        {
            $nameA = trim($a['title'] ?? '');
            $nameB = trim($b['title'] ?? '');

            if( $nameA === $nameB ) return 0;

            // Collator für korrekte deutsche Umlaute (ä, ö, ü) nutzen
            if ($collator) {
                return $collator->compare($nameA, $nameB);
            }

            // Fallback, falls Intl-Erweiterung fehlt
            return strnatcasecmp($nameA, $nameB);
        });
    }

    // Untergeordnete Elemente rekursiv sortieren
    foreach( $items as &$item )
    {
        if( !empty($item['children']) ) {
            cbSortItems($item['children'], $collator, false); // Setze $isTopLevel auf false für untergeordnete Elemente
        }
    }
}

// Angegebenes Element und seine untergeordneten Elemente entfernen
function cbRemoveItem(&$items, $removeId)
{
    foreach( $items as $key => &$item )
    {
        if( $key == $removeId ) {
            unset($items[$key]); // Remove the item
        } else {
            cbRemoveItem($item['children'], $removeId); // Check children
        }
    }
}

?>