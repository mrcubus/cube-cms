<?php

namespace Cube\Ajax;

use Cube\App;
use Cube\Container\ContainerType;
use Cube\ContainerPage\ManagedContainerRepository;
use PDOException;

/* Container, den das JavaScript in der Adresse nennt */

final class TargetContainer
{
    // null = gibt es bei diesem Mandanten nicht, liegt im Papierkorb oder die Abfrage ist gescheitert
    public static function type(
        App $app,
        int $id
    ): ?ContainerType
    {
        try {
            return ( new ManagedContainerRepository($app->pdo, C_TABLEPREFIX, (int)$app->permission['clientId']) )->typeOf($id);
        } catch( PDOException $e ) {
            error_log('PDO error TargetContainer type: '. $e->getMessage());
            return null;
        }
    }
}
