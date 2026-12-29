<?php

/* Lesen-Ansicht: Link und Relation (Auswahlfeld) */

// Gibt das HTML des Feldes ohne Label zurück. Aufruf und Aufbau von $context: siehe cbContentView()
function cbContentViewLinkSelect(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt des Feldes
): string
{
    if( !is_array($value['content'] ?? null) ) {
        return '';
    }

    $zones = cbContentViewZones($context, array_column($value['content'], 'containerId'));
    $links = [];

    foreach( $value['content'] as $postId => $post ) {
        $links[] = cbContentViewPostLink($context, $zones, $postId, $post);
    }

    if( count($links) > 1 )
    {
        return '                                                            <div class="card-plaintext">
                                                                <ul class="system-list">'."\n". implode('', array_map(fn($link) => "                                                                    <li>$link</li>\n", $links)) ."                                                                </ul>
                                                            </div>\n";
    }

    return '                                                <div class="card-plaintext">
                                                    <p>'. implode('', $links) ."</p>
                                                </div>\n";
}

?>
