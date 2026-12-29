<?php

/* Hilfetext eines Feldes für die Ausgabe bereinigen (nur erlaubte Tags und Attribute, keine Skripte) */

function cbFieldHelpHtml(
    string|null $html  # Hilfetext (HTML aus dem Rich-Text-Editor)
): string
{
    if( is_null($html) || trim($html) == '' ) {
        return '';
    }

    // Erlaubte Tags mit ihren erlaubten Attributen
    $allowed = [
        'a' => ['href', 'target', 'rel'],
        'b' => [], 'blockquote' => [], 'br' => [], 'code' => [], 'em' => [],
        'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [],
        'i' => [], 'li' => [], 'ol' => [], 'p' => [], 'pre' => ['class'], 's' => [], 'strong' => [], 'u' => [], 'ul' => [],
        'figure' => ['class'], 'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [],
        'th' => ['colspan', 'rowspan'], 'td' => ['colspan', 'rowspan']
    ];

    // Tags, die samt Inhalt entfernt werden
    $remove = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'template', 'svg', 'math'];

    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML( '<?xml encoding="utf-8"?><div id="cbHelpRoot">'. $html .'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD );
    libxml_clear_errors();

    $root = $dom->getElementById('cbHelpRoot');

    if( !$root ) {
        return '';
    }

    // Knoten rekursiv prüfen
    $clean = function( DOMNode $node ) use ( &$clean, $allowed, $remove )
    {
        // Rückwärts, weil Knoten entfernt/ersetzt werden
        for( $i = $node->childNodes->length - 1; $i >= 0; $i-- )
        {
            $child = $node->childNodes->item($i);

            // Kommentare und Verarbeitungsanweisungen entfernen
            if( in_array( $child->nodeType, [XML_COMMENT_NODE, XML_PI_NODE] ) ) {
                $node->removeChild($child);
                continue;
            }

            if( $child->nodeType !== XML_ELEMENT_NODE ) {
                continue;
            }

            $tag = strtolower($child->nodeName);

            // Gefährliche Tags samt Inhalt entfernen
            if( in_array( $tag, $remove ) ) {
                $node->removeChild($child);
                continue;
            }

            // Zuerst die Kinder bereinigen
            $clean($child);

            // Nicht erlaubter Tag: Inhalt behalten, Tag entfernen
            if( !array_key_exists( $tag, $allowed ) )
            {
                while( $child->firstChild ) {
                    $node->insertBefore( $child->firstChild, $child );
                }

                $node->removeChild($child);
                continue;
            }

            // Nicht erlaubte Attribute entfernen
            for( $a = $child->attributes->length - 1; $a >= 0; $a-- )
            {
                $attribute = $child->attributes->item($a);
                $name = strtolower($attribute->nodeName);

                if( !in_array( $name, $allowed[$tag] ) ) {
                    $child->removeAttribute($attribute->nodeName);
                }
            }

            // Links: nur http(s), mailto, tel, Anker und relative Pfade
            if( $tag == 'a' && $child->hasAttribute('href') )
            {
                $href = trim( $child->getAttribute('href') );

                if( preg_match( '/^[a-z][a-z0-9+.\-]*:/i', $href ) && !preg_match( '/^(https?|mailto|tel):/i', $href ) ) {
                    $child->removeAttribute('href');
                }
            }

            // Links in neuem Fenster immer mit noopener
            if( $tag == 'a' && $child->getAttribute('target') != '' )
            {
                $child->setAttribute('target', '_blank');
                $child->setAttribute('rel', 'noopener noreferrer');
            }
        }
    };

    $clean($root);

    // Inhalt des Wrappers ausgeben
    $return = '';

    foreach( $root->childNodes as $child ) {
        $return .= $dom->saveHTML($child);
    }

    return trim($return);
}

?>
