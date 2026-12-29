<?php

namespace Cube\Relation;

use Cube\App;
use Cube\Http\Request;
use Cube\Http\Response;
use PDOException;

/* Einstieg des Auswahl-Dialogs für Links und Relationen: Feld laden und Zugriff prüfen */

// Die Maske eines Beitrags öffnet den Dialog in einem Rahmen (Lightbox) mit den Angaben field (ID des Feldes) und hash
// (Kennung des Eingabefelds). Was ausgewählt wird, trägt das JavaScript des Dialogs dort ein.
final class RelationController
{
    private const ACTIONS = [null, 'search', 'searchResult', 'resetOverview', 'resetSearch'];

    public function __construct(
        private readonly App $app
    ) {}

    public function handle(
        Request $request
    ): Response
    {
        $field = in_array($request->action, self::ACTIONS, true) ? $this->field((int)( $request->param['field'] ?? 0 )) : null;

        return $field
            ? ( new RelationDialog($this->app, $field) )->handle($request)
            : Response::redirect(C_BACKEND_URL .'dashboard/');
    }

    private function field(
        int $id
    ): ?LookupField
    {
        try {
            return ( new LookupRepository($this->app->pdo, C_TABLEPREFIX, (int)$this->app->permission['clientId']) )->find($id, $this->app->access);
        } catch( PDOException $e ) {
            error_log('PDO error RelationController field: '. $e->getMessage());
            return null;
        }
    }
}
