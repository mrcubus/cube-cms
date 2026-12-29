<?php

namespace Cube\Search;

use Cube\App;
use Cube\Http\Request;
use Cube\Http\Response;
use PDOException;

/* Gemeinsames der Teile, die das JavaScript der Suchmaske nachlädt (ajax/search*.php) */

// Antwortet ohne Zugriff mit 403 und bei fehlenden Angaben mit 400, beides ohne Inhalt: Die Maske bleibt dann, wie sie ist.
abstract class SearchPart
{
    // Angabe in der Adresse mit der ID des Felds, für das der Auswahl-Dialog geöffnet ist
    protected const LOOKUP = 'field';

    public function __construct(
        protected readonly App $app
    ) {}

    // HTML des Teils, null = Angaben fehlen
    abstract protected function render(
        SearchTarget $target,
        array $fields,  # Durchsuchbare Felder
        array $param
    ): ?string;

    public function handle(
        Request $request
    ): Response
    {
        $target = $this->target($request->param);

        if( !$target ) {
            return Response::error(403);
        }

        foreach( ['cbBuildNestedParentArray', 'cbSearchField', 'cbSearchFields', 'cbSearchLine', 'cbSearchSet'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        $html = $this->render(
            $target,
            cbSearchFields($this->app->lang, $this->app->pdo, $this->app->permission, $target->area, $target->containerId),
            $request->param
        );

        return $html === null ? Response::error(400) : Response::html($html);
    }

    private function target(
        array $param
    ): ?SearchTarget
    {
        try {
            return SearchTarget::find(
                $this->app,
                (string)( $param['area'] ?? '' ),
                (int)( $param['container'] ?? 0 ) ?: null,
                (int)( $param[static::LOOKUP] ?? 0 ) ?: null
            );
        } catch( PDOException $e ) {
            error_log('PDO error SearchPart target: '. $e->getMessage());
            return null;
        }
    }

    // Neue leere Zeile
    protected function emptyLine(): array
    {
        return [cbRandomString() => [
            'condition' => 'include',
            'field' => 0,
            'operator' => 'equal',
            'type' => 'text',
            'value' => ''
        ]];
    }
}
