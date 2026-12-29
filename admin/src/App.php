<?php

namespace Cube;

use Cube\Access\Access;
use Cube\Http\Request;
use PDO;

/* Verbindet eine Seite des Backends mit ihrem Controller */

// Aufruf nach ini.php und cbStatus.php, siehe admin/role.php. Der Controller bekommt dieses Objekt und
// beantwortet in handle(Request) den Aufruf mit einer Response.
final class App
{
    public readonly Access $access;

    public function __construct(
        public readonly PDO $pdo,
        public readonly array $permission,  # Zugriffsrechte aus cbPermission()
        public readonly array $lang,        # Sprachdatei
        public readonly array $param,       # URL-Parameter
        public readonly string $timeFormat
    )
    {
        $this->access = new Access($permission);
    }

    // $controller ist der Name der Klasse
    public function run(
        string $controller
    ): void
    {
        ( new $controller($this) )->handle(new Request($this->param, $_POST, $_FILES, $_GET, ( $_SERVER['REQUEST_METHOD'] ?? '' ) === 'POST'))->send();
    }

    // Zeitstempel der letzten Aktion des Benutzers aktualisieren
    public function touch(): void
    {
        cbUpdateLastAction($this->pdo, $this->access->ugcId());
    }
}
