<?php

namespace Cube\Cache;

use PDO;
use PDOException;

/* Cache leeren, nachdem sich ein Beitrag, ein Template oder die Adresse der Website geändert hat */

// Für Backend und API. Innerhalb einer Transaktion erst nach ihr aufrufen (cbTransactionAfterCommit()), sonst landet der
// alte Stand sofort wieder im Cache. Ein Fehler wird nur protokolliert, die Änderung selbst ist dann schon gespeichert.
final class CacheCleaner
{
    private readonly CacheFiles $files;
    private readonly CacheRepository $entries;

    public function __construct(
        PDO $pdo,
        string $prefix,  # C_TABLEPREFIX
        string $path,    # C_CACHE_PATH
        private readonly int $clientId
    )
    {
        $this->files = new CacheFiles($path);
        $this->entries = new CacheRepository($pdo, $prefix, $clientId);
    }

    public function post(
        int $postId
    ): void
    {
        $this->files->deletePost($this->clientId, $postId);

        try {
            $this->entries->deletePost($postId);
        } catch( PDOException $e ) {
            error_log('PDO error CacheCleaner post: '. $e->getMessage());
        }
    }

    // Alle Ausgaben des Mandanten
    public function all(): void
    {
        $this->files->deleteClient($this->clientId);

        try {
            $this->entries->deleteAll();
        } catch( PDOException $e ) {
            error_log('PDO error CacheCleaner all: '. $e->getMessage());
        }
    }

    // Alle Ausgaben, die mit dem Template entstanden sind
    public function template(
        int $templateId
    ): void
    {
        try {
            // Ohne diese Liste darf auch kein Eintrag verschwinden: Die Dateien wären nicht mehr zu finden, aber weiter gültig
            foreach( $this->entries->filesOfTemplate($templateId) as $file ) {
                $this->files->delete($this->clientId, $file['path'], $file['filename']);
            }

            $this->entries->deleteTemplate($templateId);
        } catch( PDOException $e ) {
            error_log('PDO error CacheCleaner template: '. $e->getMessage());
        }
    }
}
