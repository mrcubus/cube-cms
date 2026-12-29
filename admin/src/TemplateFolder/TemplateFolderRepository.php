<?php

namespace Cube\TemplateFolder;

use Cube\Database\TreeRepository;
use Cube\Template\TemplateRepository;
use PDO;

/* Ordner für Templates in der Datenbank. Alle Abfragen dafür stehen hier oder in TreeRepository, außer denen der Übersicht (TemplateFolderOverview). */

final class TemplateFolderRepository extends TreeRepository
{
    protected const TABLE = 'template_container';

    public function find(
        int $id
    ): ?TemplateFolder
    {
        $row = $this->row($id);

        return $row ? TemplateFolder::fromRow($row) : null;
    }



    // Papierkorb ----------------------------------------------------------------------------------

    public function moveToTrash(
        int $id,
        int $ugcId
    ): void
    {
        $this->run("UPDATE {$this->table()} SET `deleted` = 1, `changed` = NOW(), `changedBy` = :ugcId WHERE `id` = :id AND `clientId` = :clientId AND `deleted` IS NULL", [
            ':ugcId' => $ugcId,
            ':id' => $id,
            ':clientId' => $this->clientId
        ]);
    }

    // Ordner im Papierkorb samt ihren Templates und Abfragen endgültig löschen. Mit $id nur diesen einen Ordner.
    // Rückgabe: Templates, deren Dateien jetzt weg können, siehe TemplateFiles::delete()
    //
    // Ein Ordner mit einem Unterordner, der nicht mitgelöscht wird, bleibt, siehe lockDeletable().
    public function deleteFromTrash(
        ?int $id = null
    ): array
    {
        return $this->transaction(function() use ( $id ): array
        {
            $ids = $this->lockDeletable($id);

            if( !$ids ) {
                return [];
            }

            $placeholders = implode(', ', array_fill(0, count($ids), '?'));

            $templates = $this->run("SELECT `id` FROM `{$this->prefix}template` WHERE `clientId` = ? AND `containerId` IN ({$placeholders}) FOR UPDATE", [$this->clientId, ...$ids])->fetchAll(PDO::FETCH_COLUMN);
            $files = ( new TemplateRepository($this->pdo, $this->prefix, $this->clientId) )->remove($templates);

            $this->run("DELETE FROM {$this->table()} WHERE `clientId` = ? AND `id` IN ({$placeholders})", [$this->clientId, ...$ids]);

            return $files;
        });
    }
}
