<?php

namespace Cube\Website;

use Cube\Cache\OutputCache;
use Throwable;

/* Seite aus dem Cache ausgeben oder die Ausgabe ihres Templates aufzeichnen, dazu die Kopfzeilen für Browser und Proxys */

// Das Template selbst bindet index.php ein, siehe dort.
final class PageOutput
{
    private bool $failed = false;

    public function __construct(
        private readonly OutputCache $cache,
        private readonly Page $page,
        private readonly bool $preview
    ) {}

    // Rückgabe: true = die Seite kam aus dem Cache und ist ausgegeben
    public function fromCache(): bool
    {
        $entry = $this->page->cachetime > 0 ? $this->cache->find([], $this->page->postId()) : null;

        // Eine Vorschau darf niemand speichern
        if( $this->preview ) {
            $this->sendPrivate();
        }

        if( $entry === null ) {
            return false;
        }

        // Was das Template selbst gesendet hat, geht vor
        $this->sendPublic(max(0, $entry->expires - time()));
        $this->cache->sendHeaders($entry);

        // Teile, die nie gecacht werden, wären im Browser veraltet oder für andere Besucher sichtbar
        if( $entry->hasDynamic() ) {
            $this->sendPrivate();
            header_remove('Expires');
        }

        $this->cache->output($entry);

        return true;
    }

    public function start(): void
    {
        if( $this->page->cachetime > 0 ) {
            $this->sendPublic($this->page->cachetime * 60);
            $this->cache->start();
        }
    }

    // Fehler im Template: Was bis dahin ausgegeben wurde, bleibt
    public function failed(
        Throwable $e
    ): void
    {
        error_log('Template error: '. $e->getMessage());
        http_response_code(500);
        $this->failed = true;
    }

    public function finish(
        bool $complete  # false = ein Teil fehlt wegen eines Datenbankfehlers
    ): void
    {
        if( $this->page->cachetime <= 0 ) {
            return;
        }

        $entry = $this->cache->end();
        $storable = $complete && !$this->failed && $entry->storable;

        // Erst jetzt steht fest, ob die Seite für alle gilt und ob es Teile gibt, die nie gecacht werden
        if( !$storable || $entry->hasDynamic() ) {
            $this->sendPrivate();
            header_remove('Expires');
        }

        if( $storable ) {
            $this->cache->save($entry, [], $this->page->postId(), (int)$this->page->template['id'], $this->page->cachetime, OutputCache::PAGE);
        }

        $this->cache->output($entry);
    }

    private function sendPrivate(): void
    {
        header('Cache-Control: private, no-store');
    }

    private function sendPublic(
        int $seconds
    ): void
    {
        header('Cache-Control: public, max-age='. $seconds);
        header('Expires: '. gmdate('D, d M Y H:i:s', time() + $seconds) .' GMT');
    }
}
