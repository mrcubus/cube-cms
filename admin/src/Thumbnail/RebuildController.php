<?php

namespace Cube\Thumbnail;

use Cube\App;
use Cube\ContainerPage\ContainerPageController;
use Cube\Field\Field;
use Cube\Field\FieldRepository;
use Cube\Http\Request;
use Cube\Http\Response;
use Throwable;

/* Fenster, das die Thumbnails eines Felds neu erzeugt: Es ruft sich selbst auf, bis alle fertig sind */

final class RebuildController extends ContainerPageController
{
    protected const ZONE = 'field';
    protected const AREA = 'rebuild';

    private readonly FieldRepository $fields;
    private readonly RebuildService $service;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        foreach( ['cbTransaction', 'cbCleanString', 'cbPostSaveThumbnail'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        $this->fields = new FieldRepository($app->pdo, C_TABLEPREFIX, $this->clientId);
        $this->service = new RebuildService($app->pdo, new RebuildRepository($app->pdo, C_TABLEPREFIX, $this->clientId), $app->permission);
    }

    public function handle(
        Request $request
    ): Response
    {
        $field = $request->id ? $this->attempt('find', fn() => $this->fields->find($request->id)) : null;

        if( !$field || !in_array($request->action, [null, 'cancel', 'thumbnail'], true) || !$this->enter($field->containerId) ) {
            return $this->toDashboard();
        }

        if( $request->action === 'cancel' ) {
            return $this->cancel($request, $field);
        }

        try {
            $progress = $this->service->step($field);
        } catch( Throwable $e ) {
            error_log('PDO error '. self::class .' step: '. $e->getMessage());
            return Response::uncached('An error occurred');
        }

        if( $progress === false ) {
            return Response::uncached('Job finished or no such job');
        }

        // Fertig: Die Ansicht des Felds öffnet das Fenster nicht mehr
        if( $progress === null ) {
            unset($_SESSION['rebuildThumbnail'][$field->containerId][$field->id]);
        }

        return Response::uncached($this->view()->part('rebuild.php', ['progress' => $progress, 'nextUrl' => $this->url(null, $field->id)]));
    }

    // Auftrag verwerfen: Schon erzeugte Thumbnails bleiben, die übrigen behalten ihre bisherige Größe
    private function cancel(
        Request $request,
        Field $field
    ): Response
    {
        if( $request->isSubmitted() && $this->csrf->valid($request, 'rebuildCancel', $field->id) && $this->attempt('cancel', fn() => $this->service->cancel($field), false) ) {
            unset($_SESSION['rebuildThumbnail'][$field->containerId][$field->id]);
        }

        return Response::redirect(C_BACKEND_URL .'fields/?'. cbBuildQuery(['id' => $field->id]));
    }
}
