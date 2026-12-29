<?php

namespace Cube\GlobalSearch;

use Cube\Access\Access;
use Cube\Database\Repository;
use PDO;

/* Suchfeld im Kopf: direkt zu einem Beitrag springen */

// Erkennt "#101" (ID des Beitrags) und eine eingefügte Adresse der Website mit "id=" oder "url=".
final class PostJump extends Repository
{
    // Adresse des Beitrags im Backend, null = keine solche Eingabe oder kein Beitrag, den der Benutzer sehen darf
    public function find(
        string $term,
        array $permission
    ): ?string
    {
        $target = self::target($term, (int)$permission['clientId']);

        if( !$target ) {
            return null;
        }

        include_once C_BACKEND_PATH .'function/function.cbContentOverview.php';

        [$column, $value] = $target;

        foreach( ['content', 'media'] as $area )
        {
            $containers = array_keys(AreaSearch::create($this->pdo, $permission, $area)->containers());

            if( !$containers ) {
                continue;
            }

            $id = $this->run("SELECT p.`id` FROM `{$this->prefix}posts` AS p WHERE p.`clientId` = ? AND p.`{$column}` = ? AND p.`deleted` IS NULL AND ". cbBuildVisibilitySql('p', '?') ." AND p.`containerId` IN(". implode(', ', array_fill(0, count($containers), '?')) .") LIMIT 1", [
                (int)$permission['clientId'],
                $value,
                ( new Access($permission) )->ugcId(),
                ...$containers
            ])->fetchColumn();

            if( $id !== false ) {
                return C_BACKEND_URL . $area .'/?'. cbBuildQuery(['id' => $id]);
            }
        }

        return null;
    }

    // Wonach gesucht wird: [Spalte, Wert], null = normaler Suchbegriff
    private static function target(
        string $term,
        int $clientId
    ): ?array
    {
        if( preg_match('/^#(\d{1,10})$/', $term, $match) ) {
            return ['id', (int)$match[1]];
        }

        if( !preg_match('#^https?://#i', $term) ) {
            return null;
        }

        parse_str((string)parse_url($term, PHP_URL_QUERY), $query);

        // Adresse eines anderen Mandanten
        if( isset($query['client']) && $query['client'] !== (string)$clientId ) {
            return null;
        }

        if( is_string($query['id'] ?? null) && ctype_digit($query['id']) ) {
            return ['id', (int)$query['id']];
        }

        return is_string($query['url'] ?? null) && $query['url'] !== '' ? ['url', $query['url']] : null;
    }
}
