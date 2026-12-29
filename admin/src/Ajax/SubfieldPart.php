<?php

namespace Cube\Ajax;

use Cube\App;
use Cube\Field\FieldRepository;
use Cube\Http\Response;
use Cube\View\View;
use PDOException;

/* Maske einer Relation: zusätzliche Felder zur Auswahl, nachdem ein anderer Ziel-Container gewählt wurde */

final class SubfieldPart
{
    public function __construct(
        private readonly App $app
    ) {}

    public function handle(
        array $param
    ): Response
    {
        $containerId = (int)( $param['container'] ?? 0 );
        $access = $this->app->access;

        if( $containerId < 1 ) {
            return Response::error(400);
        }

        // Die Maske öffnet nur, wer Felder verwalten darf
        if( !$access->admin('content', 'edit') && !$access->admin('media', 'edit') ) {
            return Response::error(403);
        }

        $type = TargetContainer::type($this->app, $containerId);

        if( !$type ) {
            return Response::error(403);
        }

        // Als Ziel wählbar sind alle Container. Die Felder eines Containers, den der Benutzer nicht sehen darf, bleiben verborgen:
        // Die Auswahl ist dann leer, damit nicht die Felder des vorher gewählten stehen bleiben.
        $subfields = $access->container($type->value, 'view', $containerId) ? $this->subfields($containerId) : [];

        return Response::html(( new View(['lang' => $this->app->lang]) )->part('fieldSubfields.php', ['subfields' => $subfields]));
    }

    private function subfields(
        int $containerId
    ): array
    {
        try {
            return ( new FieldRepository($this->app->pdo, C_TABLEPREFIX, (int)$this->app->permission['clientId']) )->subfields($containerId);
        } catch( PDOException $e ) {
            error_log('PDO error SubfieldPart subfields: '. $e->getMessage());
            return [];
        }
    }
}
