<?php

include_once(__DIR__ .'/function.cbAutolink.php');

/* HTML aus dem Rich-Text-Editor für die Ausgabe im Backend absichern */

// Erlaubt ist nur, was in CB_HTML_FILTER steht. Alles andere erscheint als Text, damit man sieht, was im Feld steht,
// Kommentare entfallen. Erlaubte Tags werden neu zusammengesetzt statt übernommen: So kommt kein "<" und kein Attribut
// in die Ausgabe, das hier nicht geprüft wurde, auch nicht aus absichtlich kaputtem HTML.
// Eine Prüfung beim Speichern ersetzt das nicht, Inhalte kommen auch über API, Regeln und alte Versionen.

// Tag => erlaubte Attribute, die Werte prüft cbHtmlFilterAttributes()
const CB_HTML_FILTER = [
    'a' => ['href', 'title', 'target', 'rel', 'download'],
    'b' => [], 'blockquote' => [], 'br' => [], 'caption' => [], 'code' => ['class'], 'dd' => [], 'del' => [], 'dl' => [], 'dt' => [], 'em' => [],
    'figcaption' => [], 'figure' => ['class'], 'h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [], 'hr' => [], 'i' => [],
    'ins' => [], 'li' => [], 'mark' => [], 'ol' => ['start'], 'p' => [], 'pre' => [], 's' => [], 'small' => [], 'span' => [], 'strong' => [],
    'sub' => [], 'sup' => [], 'table' => [], 'tbody' => [], 'td' => ['colspan', 'rowspan'], 'tfoot' => [], 'th' => ['colspan', 'rowspan'],
    'thead' => [], 'tr' => [], 'u' => [], 'ul' => []
];

// Tags ohne Ende-Tag, und Tags, die der Browser selbst schließt
const CB_HTML_FILTER_VOID = ['br', 'hr'];
const CB_HTML_FILTER_OPTIONAL = ['dd', 'dt', 'li', 'p', 'tbody', 'td', 'tfoot', 'th', 'thead', 'tr'];

function cbHtmlFilter(
    string $html,
    bool $autolink = false  # Adressen im Text in Links umwandeln
): string
{
    $open = [];

    // Offene Tags bis einschließlich Position $index schließen
    $close = function(int $index) use ( &$open ): string
    {
        $data = '';
        while( count($open) > $index ) {
            $tag = array_pop($open);
            $data .= in_array( $tag, CB_HTML_FILTER_OPTIONAL ) && count($open) > $index ? '' : "</$tag>";
        }
        return $data;
    };

    // Kommentar | Tag | Text | einzelnes "<"
    $pattern = '~<!--.*?-->|<(?<end>/?)(?<tag>[a-z][a-z0-9]*+)(?<attributes>(?:[\s/](?:[^>"\']++|"[^"]*+"|\'[^\']*+\')*+)?)>|[^<]++|<~is';

    $data = preg_replace_callback($pattern, function(array $match) use ( &$open, $close, $autolink ): string
    {
        if( str_starts_with($match[0], '<!--') ) {
            return '';
        }

        $tag = strtolower($match['tag'] ?? '');

        // Text. Innerhalb eines Links entsteht kein zweiter.
        if( $tag === '' ) {
            $text = str_replace('<', '&lt;', $match[0]);
            return $autolink && !in_array( 'a', $open ) ? cbAutolink(['text' => $text]) : $text;
        }

        if( !isset(CB_HTML_FILTER[$tag]) ) {
            return htmlspecialchars($match[0], ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
        }

        if( $match['end'] !== '' )
        {
            // Ende ohne Anfang fällt weg, sonst könnte es Elemente der Seite schließen
            $positions = array_keys($open, $tag, true);
            return $positions ? $close(end($positions)) : '';
        }

        if( !in_array( $tag, CB_HTML_FILTER_VOID ) ) {
            $open[] = $tag;
        }

        return '<'. $tag . cbHtmlFilterAttributes($tag, $match['attributes']) .'>';
    }, $html);

    // Nicht zerlegbar: alles als Text ausgeben
    if( is_null($data) ) {
        return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }

    return $data . $close(0);
}



/* Erlaubte Attribute eines Tags neu zusammensetzen */

function cbHtmlFilterAttributes(
    string $tag,
    string $source  # Alles zwischen Tag-Name und ">"
): string
{
    preg_match_all('~(?<name>[^\s"\'>/=]++)(?:\s*=\s*(?:"(?<double>[^"]*+)"|\'(?<single>[^\']*+)\'|(?<plain>[^\s"\'>]++)))?~', $source, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

    $attributes = [];

    foreach( $matches ?: [] as $match )
    {
        $name = strtolower($match['name']);

        // Wie im Browser zählt nur die erste Angabe
        if( !in_array( $name, CB_HTML_FILTER[$tag] ) || array_key_exists( $name, $attributes ) ) {
            continue;
        }

        $value = html_entity_decode($match['double'] ?? $match['single'] ?? $match['plain'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');

        $attributes[$name] = match( $name ) {
            'href' => cbHtmlFilterUrl($value),
            'class' => preg_match($tag == 'figure' ? '/^table$/D' : '/^language-[\w-]+$/D', $value) ? $value : null,
            'colspan', 'rowspan', 'start' => preg_match('/^\d{1,4}$/D', $value) ? $value : null,
            'target' => $value === '_blank' ? $value : null,
            'rel' => implode(' ', array_intersect(preg_split('/\s+/', strtolower($value)), ['nofollow', 'noopener', 'noreferrer', 'sponsored', 'ugc'])) ?: null,
            default => $value
        };
    }

    // Eine Seite im neuen Fenster darf nicht auf das Backend zugreifen
    if( isset($attributes['target']) ) {
        $attributes['rel'] = implode(' ', array_unique([...array_filter(explode(' ', $attributes['rel'] ?? '')), 'noopener', 'noreferrer']));
    }

    $data = '';

    foreach( array_filter($attributes, fn($value) => !is_null($value)) as $name => $value ) {
        $data .= ' '. $name .'="'. htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8') .'"';
    }

    return $data;
}



/* Adresse eines Links prüfen, null = nicht erlaubt */

// Erlaubt sind Webadressen, E-Mail, Telefon, Anker und Pfade der eigenen Website, aber nicht z. B. "javascript:"
function cbHtmlFilterUrl(
    string $url
): ?string
{
    // Browser überlesen Steuerzeichen, auch mitten in "javascript:"
    $url = preg_replace('/[\x00-\x1F\x7F]+/', '', trim($url, "\x00..\x20"));

    if( preg_match('~^([^/?#:]*):~', $url, $match) && !in_array( strtolower($match[1]), ['http', 'https', 'mailto', 'tel'] ) ) {
        return null;
    }

    return $url;
}

?>
