<?php

/* Suche: Erzeugt einen äußeren UND-Block */

function cbSearchSet(
    array $lang,         # Sprachdatei
    string $area,        # Bereich
    mixed $containerId,  # Container-ID
    mixed $fieldId,      # Feld-ID
    array $setArray,     # Array mit Suchkriterien des Sets
    string $embedType,   # Einbindung (default|ajax)
    array $fields        # Array mit allen durchsuchbaren Feldern
)
{
    // Daten
    $data = '';

    // Sets ausgeben
    foreach( $setArray as $setId => $set )
    {
        // Außer am ersten Block soll immer das Wort "und" zwischen den Blöcken erscheinen
        if( $setId != key($setArray) || $embedType == 'ajax' ) {
            $data .= '                                    <div class="card-search-and">'. cbHtml($lang['search']['and']) ."</div>\n";
        }

        $data .= '                                    <div class="card-search" data-set="'. $setId .'">'."\n";

        // Zeile erzeugen
        $data .= cbSearchLine(
            $lang,        # Sprachdatei
            $area,         # Bereich
            $containerId,  # Container-ID
            $fieldId,      # Feld-ID
            $setId,        # Set-ID
            $set,          # Set als Array
            $fields        # Array mit allen durchsuchbaren Feldern
        );

        $data .= "                                    </div>\n";
    }

    return $data;
}

?>