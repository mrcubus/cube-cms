<?php

namespace Cube\Ajax;

use Cube\App;
use Cube\Container\ContainerOverview;
use Cube\Container\ContentContainerController;
use Cube\Container\MediaContainerController;
use Cube\Group\GroupController;
use Cube\Group\GroupOverview;
use Cube\Http\Response;
use Cube\Post\PostColumnRepository;
use Cube\Post\PostColumns;
use Cube\Post\PostColumnValues;
use Cube\RuleFolder\RuleFolderController;
use Cube\RuleFolder\RuleFolderOverview;
use Cube\TemplateFolder\TemplateFolderController;
use Cube\TemplateFolder\TemplateFolderOverview;
use PDOException;

/* Eintrag einer Übersicht auf- oder zuklappen: liefert die Zeilen der Einträge darunter */

final class TreePart
{
    // Einstellungen: Bereich => [Controller mit toggle(), Übersicht mit columns(), Adresse]. Neue Bereiche mit Eltern-Einträgen hier ergänzen.
    private const SETTINGS = [
        'settingsContent'  => [ContentContainerController::class, ContainerOverview::class, 'settingsContent'],
        'settingsMedia'    => [MediaContainerController::class, ContainerOverview::class, 'settingsMedia'],
        'settingsGroup'    => [GroupController::class, GroupOverview::class, 'group'],
        'settingsRule'     => [RuleFolderController::class, RuleFolderOverview::class, 'settingsRule'],
        'settingsTemplate' => [TemplateFolderController::class, TemplateFolderOverview::class, 'settingsTemplate']
    ];

    private const POSTS = ['content', 'media'];

    public function __construct(
        private readonly App $app
    ) {}

    public function handle(
        array $param
    ): Response
    {
        $area = (string)( $param['area'] ?? '' );
        $id = (int)( $param['id'] ?? 0 );
        $open = UiState::isOpen($param);
        $isPosts = in_array($area, self::POSTS, true);

        if( ( !$isPosts && !isset(self::SETTINGS[$area]) ) || $id < 1 || $open === null ) {
            return Response::error(400);
        }

        if( !$open ) {
            UiState::closeItem($area, $id);
            return Response::html('');
        }

        return $isPosts ? $this->posts($area, $id, $param) : $this->settings($area, $id, $param);
    }

    // Der Controller des Bereichs prüft, ob der Benutzer ihn sehen darf, und merkt sich den Eintrag
    private function settings(
        string $area,
        int $id,
        array $param
    ): Response
    {
        [$controller, $overview, $path] = self::SETTINGS[$area];
        $items = ( new $controller($this->app) )->toggle($id);

        return $items === null
            ? Response::error(403)
            : $this->rows($area, $path, $overview::columns($this->app->lang), $items, 'name', $param);
    }

    // Beiträge und Medien, in der Übersicht und im Auswahl-Dialog. Der zeigt auch ausgeblendete Container.
    private function posts(
        string $area,
        int $id,
        array $param
    ): Response
    {
        $containerId = (int)( $param['container'] ?? 0 );

        if( $containerId < 1 ) {
            return Response::error(400);
        }

        // Der Container muss zu diesem Bereich gehören
        if( TargetContainer::type($this->app, $containerId)?->value !== $area || !$this->app->access->container($area, 'view', $containerId) ) {
            return Response::error(403);
        }

        foreach( ['cbBuildNestedParentArray', 'cbContentContainerFields', 'cbContentOverview'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        UiState::openItem($area, $id);

        // Untergeordnete Beiträge sind immer nach Titel sortiert
        $items = cbContentOverview(
            $this->app->lang,
            $this->app->pdo,
            $this->app->permission,
            $param,
            $containerId,
            'title',
            'asc',
            PHP_INT_MAX,  # Alle, ohne Seiten
            1,
            $area,
            $area,
            $id,
            UiState::openItems($area)
        )['items'] ?? null;

        if( !is_array($items) ) {
            UiState::closeItem($area, $id);
            return Response::error(500);
        }

        // Gleiche Spalten wie in der Übersicht (Post\PostListController), im Auswahl-Dialog nur die schmalen Standardspalten
        try {
            $table = $this->columns($area, $containerId, $param)->table();
            $items = ( new PostColumnValues($this->app->pdo, C_TABLEPREFIX, (int)$this->app->permission['clientId'], $this->app->lang, $_SESSION['dateFormat'], $this->app->timeFormat) )->fill($items, $table);
        } catch( PDOException $e ) {
            error_log('PDO error TreePart columns: '. $e->getMessage());
            UiState::closeItem($area, $id);
            return Response::error(500);
        }

        return $this->rows($area, $area, $table, $items, 'title', $param);
    }

    private function columns(
        string $area,
        int $containerId,
        array $param
    ): PostColumns
    {
        if( self::isDialog($param) ) {
            return PostColumns::dialog($this->app->lang);
        }

        return ( new PostColumnRepository($this->app->pdo, C_TABLEPREFIX, (int)$this->app->permission['clientId']) )->load(
            $this->app->lang,
            $area === 'media',
            $containerId,
            $this->app->access->ugcId(),
            cbContentContainerFields($this->app->pdo, $this->app->permission, $containerId)['view']
        );
    }

    private function rows(
        string $area,
        string $path,
        array $table,
        array $items,
        string $sort,
        array $param
    ): Response
    {
        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';

        return Response::html((string)cbBuildTable(
            $this->app->lang,
            $this->app->permission,
            $this->app->timeFormat,
            $table,
            $items,
            $sort,
            'asc',
            C_BACKEND_URL . $path .'/',
            $param,
            $area,
            '',
            'ajax',
            self::isDialog($param) ? 1 : null
        ));
    }

    // Auswahl-Dialog für Links und Relationen, siehe Relation\RelationDialog
    private static function isDialog(
        array $param
    ): bool
    {
        return (int)( $param['lightbox'] ?? 0 ) === 1;
    }
}
