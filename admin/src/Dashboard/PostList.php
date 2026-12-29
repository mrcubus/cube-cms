<?php

namespace Cube\Dashboard;

use Cube\Access\Access;
use Cube\Database\Repository;
use Cube\GlobalSearch\AreaSearch;
use PDO;

/* Gemeinsames der Listen auf dem Dashboard: Beiträge und Medien, deren Seite der Benutzer öffnen darf */

// Also dieselben Regeln wie in Post\PostController: nur sichtbare Container mit dem Recht dazu, nichts Gelöschtes und
// private Beiträge nur für die Person, die sie erstellt hat.
abstract class PostList extends Repository
{
    public function __construct(
        PDO $pdo,
        string $prefix,
        protected readonly array $permission,  # Zugriffsrechte aus cbPermission()
        protected readonly array $containers   # Ergebnis von containers()
    )
    {
        parent::__construct($pdo, $prefix);

        include_once C_BACKEND_PATH .'function/function.cbContentOverview.php';
    }

    // Container beider Bereiche, leer = kein Zugriff: [ID => ['area' => content|media, 'name' => ...]]
    public static function containers(
        PDO $pdo,
        array $permission
    ): array
    {
        $containers = [];

        foreach( ['content', 'media'] as $area ) {
            foreach( AreaSearch::create($pdo, $permission, $area)->containers() as $id => $container ) {
                $containers[$id] = ['area' => $area, 'name' => $container['name']];
            }
        }

        return $containers;
    }

    // Bedingung für die Tabelle posts (Alias "p"): [SQL, Parameter]. Ohne Container nicht aufrufen.
    protected function visible(): array
    {
        return [
            "p.`clientId` = ? AND p.`deleted` IS NULL AND p.`containerId` IN(". implode(', ', array_fill(0, count($this->containers), '?')) .") AND ". cbBuildVisibilitySql('p', '?'),
            [(int)$this->permission['clientId'], ...array_keys($this->containers), $this->ugcId()]
        ];
    }

    // Name des Containers und Adresse des Beitrags ergänzen
    protected function link(
        array $row,
        string $id = 'id'  # Spalte mit der ID des Beitrags
    ): array
    {
        $container = $this->containers[(int)$row['containerId']];

        return $row + [
            'containerName' => $container['name'],
            'url' => C_BACKEND_URL . $container['area'] .'/?'. cbBuildQuery(['id' => $row[$id]])
        ];
    }

    protected function ugcId(): int
    {
        return ( new Access($this->permission) )->ugcId();
    }
}
