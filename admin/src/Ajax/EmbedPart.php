<?php

namespace Cube\Ajax;

use Cube\App;
use Cube\Http\Response;
use Cube\Post\PostArea;
use Cube\View\View;

/* Maske eines Beitrags: leerer neuer Absatz, nachdem auf das Plus geklickt wurde */

final class EmbedPart
{
    public function __construct(
        private readonly App $app
    ) {}

    public function handle(
        array $param
    ): Response
    {
        $containerId = (int)( $param['container'] ?? 0 );
        $path = trim((string)( $param['path'] ?? '' ), '|');

        // Ohne Pfad hätten die Eingabefelder keinen Platz im Formular
        if( $containerId < 1 || $path === '' ) {
            return Response::error(400);
        }

        if( !$this->allowed($containerId) || !( $area = PostArea::load($this->app, $containerId) ) ) {
            return Response::error(403);
        }

        foreach( ['cbContentEdit', 'cbContentPath'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        $fields = cbContentEdit(
            $this->app->lang,
            $this->app->pdo,
            $this->app->permission,
            $this->app->timeFormat,
            null,
            $area->type->value,
            $area->container,
            $area->structure['edit'] ?? [],
            $area->fields['edit'],
            [],
            // Bis zum Speichern hat der Absatz eine zufällige Kennung
            $path .'|new-'. bin2hex(random_bytes(5)),
            $param,
            null
        );

        return Response::html(( new View(['lang' => $this->app->lang]) )->part('contentEmbedNew.php', ['fields' => $fields]));
    }

    // Den Container der Absätze sehen und darin anlegen oder bearbeiten
    private function allowed(
        int $containerId
    ): bool
    {
        $type = TargetContainer::type($this->app, $containerId);
        $has = fn(string $right) => $this->app->access->container($type->value, $right, $containerId);

        return $type !== null && $has('view') && ( $has('new') || $has('edit') );
    }
}
