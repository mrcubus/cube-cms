<?php

namespace Cube\Website;

use PDO;
use PDOException;

/* Aufruf einer Seite der Website: verbindet mit der Datenbank und findet die Seite */

// Ablauf in index.php: PageRequest liest die Adresse, PageFinder sucht Beitrag und Template, PageOutput gibt sie aus.
// Geht etwas nicht, wirft jeder Schritt einen PageError mit der passenden Antwort.
final class Website
{
    public readonly PDO $pdo;

    public function __construct(
        private readonly PageRequest $request
    )
    {
        try {
            $this->pdo = new PDO('mysql:host='. C_DBHOST .';dbname='. C_DBNAME .';charset=utf8mb4', C_DBUSER, C_DBPASSWORD, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
        } catch( PDOException $e ) {
            error_log('Database connection error: '. $e->getMessage());
            throw PageError::unavailable();
        }

        include_once C_BACKEND_PATH .'function/function.cbMigrationPending.php';
        if( cbMigrationPending($this->pdo)['pending'] ) {
            throw PageError::maintenance();
        }
    }

    public function page(
        bool $preview
    ): Page
    {
        try {
            return ( new PageFinder(new PageRepository($this->pdo, C_TABLEPREFIX, $this->request->clientId, C_TEMPLATE_PATH)) )->find($this->request, $preview);
        } catch( PDOException $e ) {
            error_log('PDO error Website: '. $e->getMessage());
            throw PageError::unavailable();
        }
    }
}
