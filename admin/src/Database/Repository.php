<?php

namespace Cube\Database;

use PDO;
use PDOStatement;
use Throwable;

/* Gemeinsames aller Klassen mit Datenbankabfragen */

// Eine PDOException wird an den Aufrufer weitergereicht. Gehören die Daten einem Mandanten, steht er fest in der
// abgeleiteten Klasse, z.B. RoleRepository.
abstract class Repository
{
    public function __construct(
        protected readonly PDO $pdo,
        protected readonly string $prefix  # C_TABLEPREFIX
    ) {}

    // Alles oder nichts: Bei einem Fehler bleibt die Datenbank unverändert, der Fehler geht an den Aufrufer
    public function transaction(
        callable $change
    ): mixed
    {
        $this->pdo->beginTransaction();

        try {
            $result = $change();
            $this->pdo->commit();

            return $result;
        } catch( Throwable $e ) {
            if( $this->pdo->inTransaction() ) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    // SET-Teil und Parameter. Die Spaltennamen kommen aus dem Programm (siehe z.B. RoleForm), nie aus einer Eingabe.
    protected function set(
        array $columns
    ): array
    {
        $set = $params = [];

        foreach( $columns as $column => $value ) {
            $set[] = "`{$column}` = :{$column}";
            $params[":{$column}"] = $value;
        }

        return [implode(', ', $set), $params];
    }

    // Wer hat den Eintrag wann angelegt und zuletzt geändert?
    // Rückgabe: ['created' => [...], 'changed' => [...]] mit date, ugcId, type, groupId, deleted, firstname, lastname (ugcId null = unbekannt)
    protected function historyOf(
        string $table,  # Tabelle ohne Präfix, hat die Spalten created(By), changed(By) und clientId
        int $id,
        int $clientId
    ): array
    {
        $history = [];

        foreach( ['created', 'changed'] as $event )
        {
            $history[$event] = $this->run("SELECT
    e.`{$event}` AS `date`,
    ugc.`id` AS `ugcId`,
    ugc.`type`,
    ugc.`groupId`,
    ( ugc.`deleted` = 1 OR g.`deleted` = 1 ) AS `deleted`,
    u.`firstname`,
    u.`lastname`
FROM `{$this->prefix}{$table}` AS e
LEFT JOIN `{$this->prefix}user_group_client` AS ugc ON ugc.`id` = e.`{$event}By` AND ( ugc.`clientId` = e.`clientId` OR ugc.`type` = 'superadmin' )
LEFT JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId`
LEFT JOIN `{$this->prefix}group` AS g ON g.`id` = ugc.`groupId`
WHERE e.`id` = :id AND e.`clientId` = :clientId", [
                ':id' => $id,
                ':clientId' => $clientId
            ])->fetch(PDO::FETCH_ASSOC) ?: ['date' => null, 'ugcId' => null];
        }

        return $history;
    }

    protected function run(
        string $sql,
        array $params = []
    ): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt;
    }
}
