<?php

/* cbHtmlFilter(): HTML aus dem Rich-Text-Editor absichern, auch gegen absichtlich kaputte Eingaben */

include __DIR__ .'/lib.php';
include T_ROOT .'admin/function/function.cbHtmlFilter.php';

$same = function(string $name, string $html): void {
    $result = cbHtmlFilter($html);
    tCheck("$name bleibt unverändert", $result === $html, $result);
};
$becomes = function(string $name, string $html, string $expected, bool $autolink = false): void {
    $result = cbHtmlFilter($html, $autolink);
    tCheck($name, $result === $expected, $result);
};

/* 1. Was der Editor erzeugt, kommt unverändert an */

$same('Text', 'Text & mehr &amp; &nbsp; "Zitat" > 5 äöü €');
$same('Absatz', "<p>Zeile<br>zwei <strong>fett</strong> <i>kursiv</i> <u>u</u> <s>s</s> <code>c</code></p>\n<h2>Titel</h2>");
$same('Liste', '<ul><li>eins<ol start="3"><li>zwei</li></ol></li></ul><blockquote><p>Zitat</p></blockquote>');
$same('Tabelle', '<figure class="table"><table><thead><tr><th colspan="2">a</th></tr></thead><tbody><tr><td rowspan="2">b</td></tr></tbody></table></figure>');
$same('Quellcode', '<pre><code class="language-php">&lt;?php echo 1; ?&gt;</code></pre>');
foreach( ['https://example.test/?a=1&amp;b=2#c', 'http://example.test', 'mailto:a@example.test', 'tel:+49123', '/seite', 'seite.html', '#anker', '?id=1', '//example.test/x', '/a:b', '?a=b:c', '#a:b', ''] as $url ) {
    $same("Link $url", "<a href=\"$url\">Link</a>");
}
$same('Link in neuem Fenster', '<a href="/" target="_blank" rel="nofollow noopener noreferrer">Link</a>');
$same('Link zum Herunterladen', '<a href="/" download="file" title="Titel &amp; mehr">Link</a>');
$same('Markierung eines Vergleichs', "<p>Ein \x03kurzer\x04 \x01langer\x02 Text</p>");
$same('leerer Text', '');

/* 2. Gleichwertige Schreibweisen */

$becomes('Großbuchstaben und einfache Anführungszeichen', "<P><A HREF='/x'>a</A><BR/></P>", '<p><a href="/x">a</a><br></p>');
$becomes('Attribut ohne Anführungszeichen', '<a href=/x title=y>a</a>', '<a href="/x" title="y">a</a>');
$becomes('Zeilenumbruch im Tag', "<a\nhref=\"/x\"\n>a</a>", '<a href="/x">a</a>');
$becomes('Neues Fenster ohne rel', '<a href="/" target="_blank">a</a>', '<a href="/" target="_blank" rel="noopener noreferrer">a</a>');
$becomes('Anderes Fenster', '<a href="/" target="oben">a</a>', '<a href="/">a</a>');
$becomes('Kommentar', '<p>a<!-- <b>x</b> -->b</p>', '<p>ab</p>');
$becomes('Kaufmännisches Und in der Adresse', '<a href="/?a=1&b=2">a</a>', '<a href="/?a=1&amp;b=2">a</a>');

/* 3. Unerlaubte Tags erscheinen als Text */

foreach( ['script', 'style', 'iframe', 'svg', 'math', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'title', 'template', 'noscript', 'base', 'link', 'meta', 'body', 'img', 'video', 'audio', 'div', 'bdo', 'plaintext', 'select', 'sscript'] as $tag ) {
    $becomes("<$tag>", "<$tag>x</$tag>", "&lt;$tag&gt;x&lt;/$tag&gt;");
}
$becomes('Unerlaubtes Tag mit Attribut', '<img src=x onerror="alert(1)">', '&lt;img src=x onerror=&quot;alert(1)&quot;&gt;');
$becomes('Leerzeichen vor dem Namen', '< script>x</ script>', '&lt; script>x&lt;/ script>');
$becomes('Nicht geschlossenes Tag', 'a <script src=x', 'a &lt;script src=x');
$becomes('Nicht geschlossenes erlaubtes Tag', '<b onclick="x"', '&lt;b onclick="x"');
$becomes('Offener Kommentar', '<!-- x <b>y</b>', '&lt;!-- x <b>y</b>');
$becomes('Kurzer Kommentar', '<!--><script>x</script>-->', '');
$becomes('Tag im Tag', '<scr<b>ipt>x</b>', '&lt;scr<b>ipt>x</b>');
$becomes('Bindestrich im Namen', '<b-x>y</b-x>', '&lt;b-x>y&lt;/b-x>');
$becomes('Doppelpunkt im Namen', '<b:x>y', '&lt;b:x>y');
$becomes('Doctype, CDATA, Anweisung', '<!DOCTYPE a><![CDATA[x]]><?php x ?>', '&lt;!DOCTYPE a>&lt;![CDATA[x]]>&lt;?php x ?>');

/* 4. Unerlaubte Attribute und Adressen fallen weg */

foreach( ['onclick="x"', "onfocus='x'", 'onmouseover=x', 'OnClick = "x"', 'style="position:fixed"', 'id="x"', 'name="x"', 'class="x"', 'tabindex="1"', 'data-x="1"', '/onclick="x"', '="x"', 'onclick'] as $attribute ) {
    $becomes("Attribut $attribute", "<p $attribute>a</p>", '<p>a</p>');
}
$becomes('Ende des Attributs vorgetäuscht', '<a title="x>&quot; onclick=&quot;y">a</a>', '<a title="x&gt;&quot; onclick=&quot;y">a</a>');
$becomes('Anführungszeichen im Namen eines Attributs', '<p x"onclick="y">a</p>', '&lt;p x"onclick="y">a');
$becomes('Nur das erste Attribut zählt', '<a href="/a" href="javascript:x">a</a>', '<a href="/a">a</a>');
$becomes('Erstes Attribut unerlaubt', '<a href="javascript:x" href="/a">a</a>', '<a>a</a>');
$becomes('Fremde Klassen', '<figure class="table x">a</figure><code class="language-php x">b</code>', '<figure>a</figure><code>b</code>');
$becomes('Ungültige Zahl', '<ol start="1x"><li>a</li></ol>', '<ol><li>a</li></ol>');
foreach( ['javascript:x', 'JaVaScRiPt:x', ' javascript:x', "java\tscript:x", "java\nscript:x", "\x01javascript:x", 'java&#9;script:x', '&#106;avascript:x', '&#x6A;avascript:x', 'javascript&colon;x', 'java&NewLine;script:x', 'vbscript:x', 'data:text/html,x', 'blob:x', 'file:///x', 'view-source:x', 'unbekannt:x', ':x'] as $url ) {
    $becomes('Adresse '. json_encode($url), "<a href=\"$url\">a</a>", '<a>a</a>');
}

/* 5. Offene und überzählige Tags können die Seite nicht verändern */

$becomes('Offene Tags werden geschlossen', '<table><tr><td><b>a', '<table><tr><td><b>a</b></table>');
$becomes('Offener Absatz', '<p>a<p>b', '<p>a<p>b</p>');
$becomes('Ende ohne Anfang', '</p></table>a</b>', 'a');
$becomes('Überkreuzt', '<b><i>a</b>b</i>', '<b><i>a</i></b>b');
$becomes('Sehr tief verschachtelt', str_repeat('<b>', 5000) .'a', str_repeat('<b>', 5000) .'a'. str_repeat('</b>', 5000));
$long = '<p>'. str_repeat('Wort &amp; ', 200000) .'</p>';
tCheck('Sehr langer Text', cbHtmlFilter($long) === $long);
$becomes('Sehr langes offenes Attribut', '<a title="'. str_repeat('x', 1000000), '&lt;a title="'. str_repeat('x', 1000000));

/* 6. Automatische Links nur im Text, nie in Attributen oder in vorhandenen Links */

$link = fn(string $url) => "<a href=\"$url\" target=\"_blank\" rel=\"noopener noreferrer\">$url</a>";
$becomes('Adresse im Text', '<p>Siehe https://example.test/?a=1&amp;b=2</p>', '<p>Siehe '. $link('https://example.test/?a=1&amp;b=2') .'</p>', true);
$becomes('Vorhandener Link', '<a href="https://example.test/?a/onfocus=b">https://example.test</a> <b>https://b.test</b>', '<a href="https://example.test/?a/onfocus=b">https://example.test</a> <b>'. $link('https://b.test') .'</b>', true);
$becomes('Adresse in einem unerlaubten Tag', '<img src="https://example.test/x">', '&lt;img src=&quot;https://example.test/x&quot;&gt;', true);
$becomes('Ohne automatische Links', 'https://example.test', 'https://example.test');

/* 7. Zufällig zusammengesetzte Eingaben: In der Ausgabe steht nie etwas Unerlaubtes, und kein Tag wird öfter geschlossen als geöffnet */

$parts = ['<', '>', '"', "'", '=', '/', ' ', "\t", "\n", "\0", '`', '&quot;', '&#60;', '&lt;', '<!--', '-->', '<b', '</b>', '<a ', '</a>', '<p>', '<table>', '</table>', '<td ', '<svg/', '<script>', '</script>', '<style>', '<img src=x ', 'href=', 'title="', 'onclick=x', 'onerror="x"', 'style=x', 'javascript:x', 'java&#9;script:', 'https://x.test/?a/onfocus=b', 'www.x.test', 'text', 'ä', "\xC3", '<br/>', '<![CDATA[', ']]>', '<?', '?>'];
mt_srand(1);
$bad = [];
$allowed = '~<(?:/[a-z0-9]+|[a-z0-9]+(?: (?:href|title|target|rel|download|class|start|colspan|rowspan)="[^"<>]*")*)>~';
for( $run = 0; $run < 100000 && !$bad; $run++ )
{
    $html = '';
    for( $i = mt_rand(2, 14); $i > 0; $i-- ) {
        $html .= $parts[mt_rand(0, count($parts) - 1)];
    }
    foreach( [false, true] as $autolink )
    {
        $result = cbHtmlFilter($html, $autolink);
        preg_match_all('~<(/?)([a-z0-9]+)~', $result, $tags);
        $hrefs = preg_match_all('~ href="([^"]*)"~', $result, $found) ? $found[1] : [];

        $count = $closed = [];
        foreach( $tags[2] as $i => $tag ) {
            $count[$tag] = ( $count[$tag] ?? 0 ) + ( $tags[1][$i] === '/' ? -1 : 1 );
            if( $count[$tag] < 0 ) {
                $closed[] = $tag;
            }
        }

        if(
            str_contains(preg_replace($allowed, '', $result), '<') ||
            array_diff($tags[2], array_keys(CB_HTML_FILTER)) ||
            array_filter($hrefs, fn($href) => preg_match('~^\s*(java|vb)?script:~i', preg_replace('/[\x00-\x20]/', '', html_entity_decode($href, ENT_QUOTES | ENT_HTML5)))) ||
            $closed
        ) {
            $bad = [$html, $result];
        }
    }
}
tCheck('100.000 zufällige Eingaben', !$bad, array_map('addcslashes', $bad, array_fill(0, count($bad), "\0..\37\177..\377")));

tDone();
