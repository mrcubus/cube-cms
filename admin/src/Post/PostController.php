<?php

namespace Cube\Post;

use Cube\App;
use Cube\Container\ContainerType;
use Cube\ContainerPage\ManagedContainerRepository;
use Cube\Http\Request;
use Cube\Http\Response;
use PDOException;

/* Einstieg der Beiträge und Medien-Einträge: Container und Beitrag laden, Zugriff prüfen, Seite auswählen */

// Der Bereich richtet sich nach dem Container: Ein Medien-Eintrag öffnet sich auch über content/ als Medium.
// Die Seiten selbst stehen in PostListController, PostFormController, PostViewController und PostVersionController.
abstract class PostController
{
    protected const TYPE = ContainerType::Content;

    // Aktion => Seite, null = die Seite kommt ohne Aktion aus
    private const LIST_ACTIONS = ['searchResult', 'trash', 'columns', 'clear', 'search', 'resetOverview', 'resetSearch', 'resetTrash'];
    private const POST_ACTIONS = ['edit', 'delete', 'deleteFinal', 'export', 'relation', 'version', 'versions'];
    private const OTHER_ACTIONS = ['new', 'recover', 'structure', 'searchGlobal', 'searchGlobalReset'];

    public function __construct(
        private readonly App $app
    ) {}

    public function handle(
        Request $request
    ): Response
    {
        $access = $this->app->access;
        $dashboard = Response::redirect(C_BACKEND_URL .'dashboard/');

        // Inhalte der Mandanten sind für Superadmins gesperrt
        if(
            $access->isSuperadmin() ||
            ( $request->action !== null && !in_array($request->action, [...self::LIST_ACTIONS, ...self::POST_ACTIONS, ...self::OTHER_ACTIONS], true) )
        ) {
            return $dashboard;
        }

        $post = null;
        $containerId = isset($request->param['container']) ? (int)$request->param['container'] : null;

        if( $request->id !== null )
        {
            include_once C_BACKEND_PATH .'function/function.cbPostRead.php';

            // Private Beiträge liest nur ihr Ersteller
            $row = cbPostRead($this->app->pdo, $this->app->permission, $request->id);

            if( !$row ) {
                return $dashboard;
            }

            $post = Post::fromRow($row);
            $containerId = $post->containerId;
        }

        $area = $containerId === null ? null : PostArea::load($this->app, $containerId);

        if( $containerId !== null && !$area ) {
            return $dashboard;
        }

        $type = $area->type ?? static::TYPE;
        $allowed = $access->isAdmin() ? null : $access->containers($type->value, 'view');

        if( $allowed === [] ) {
            return $dashboard;
        }

        $visible = $this->visible($type, $allowed);

        // Ausgeblendete oder gelöschte Container und die ohne Recht sind nicht dabei
        if( $area && !in_array($area->id, array_map('intval', array_column($visible, 'id')), true) ) {
            return $dashboard;
        }

        if( !$area ) {
            return ( new PostStartController($this->app, $type, $visible) )->handle($request);
        }

        if( $post ) {
            $page = match( $request->action ) {
                'edit'                            => PostFormController::class,
                'relation', 'version', 'versions' => PostVersionController::class,
                default                           => PostViewController::class
            };
        } else {
            $page = $request->action === 'new' ? PostFormController::class : PostListController::class;
        }

        return ( new $page($this->app, $type, $visible, $area, $post) )->handle($request);
    }

    // Eingeblendete Container für Navigation und Zugriff
    private function visible(
        ContainerType $type,
        ?array $allowed
    ): array
    {
        try {
            return ( new ManagedContainerRepository($this->app->pdo, C_TABLEPREFIX, (int)$this->app->permission['clientId']) )->visible($type, $allowed);
        } catch( PDOException $e ) {
            error_log('PDO error PostController visible: '. $e->getMessage());
            return [];
        }
    }
}
