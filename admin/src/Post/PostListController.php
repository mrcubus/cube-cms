<?php

namespace Cube\Post;

use Cube\Container\ContainerType;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;
use Cube\Structure\Structure;
use PDOException;

/* Übersicht, Suche und Papierkorb eines Containers */

final class PostListController extends PostPageController
{
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetSearch'   => [['search', 'searchResult'], 'search'],
        'resetTrash'    => [['trash'], 'trash']
    ];

    private const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'id', 'offline', 'online', 'title', 'workflow'];
    private const MEDIA_SORT_FIELDS = ['filesize', 'height', 'width'];

    public function handle(
        Request $request
    ): Response
    {
        return match( $request->action ) {
            null, 'searchResult', 'trash'                => $this->list($request),
            'search'                                     => $this->canSearch() ? $this->search($request, 'contentSearch.php', containerId: $this->area->id) : $this->redirect(),
            'columns'                                    => $this->saveColumns($request),
            'clear'                                      => $this->clear($request),
            'resetOverview', 'resetSearch', 'resetTrash' => $this->reset($request->action),
            default                                      => $this->redirect()
        };
    }



    // Liste ---------------------------------------------------------------------------------------

    private function list(
        Request $request
    ): Response
    {
        $action = $request->action;

        if(
            ( $action === 'searchResult' && ( !$this->canSearch() || !$this->searchFields() ) ) ||
            ( $action === 'trash' && !$this->hasTrash() )
        ) {
            return $this->redirect();
        }

        foreach( ['cbBuildTable', 'cbBuildGrid', 'cbContentOverview', 'cbExportFormats', 'cbPagination'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        $this->app->touch();

        // Auswahl des Benutzers, sonst Standard des Containers, sonst fester Standard
        $isMedia = $this->type === ContainerType::Media;
        $columns = $this->attempt('columns', fn() => $this->columns()->load($this->lang, $isMedia, $this->area->id, $this->app->access->ugcId(), $this->area->fields['view']))
            ?? PostColumns::create($this->lang, $isMedia, $this->area->fields['view'], null, null, null);
        $table = $columns->table();

        $container = $this->area->container;
        $sortFields = $this->sortFields($table);
        $list = new ListState($this->store(), $this->storeKey(), $request->param, $sortFields,
            in_array($container['sort'], $sortFields, true) ? $container['sort'] : 'title',
            $container['order'] ?? 'asc',
            (int)( $container['itemsPerPage'] ?? 25 )
        );

        if( $list->redirect !== null ) {
            return $list->redirect === '' ? $this->redirect() : Response::redirect($this->baseUrl() .'?'. $list->redirect);
        }

        // Spalten mit Feldern sortieren nach dem Feldnamen
        $sort = $table[$list->sort]['field']['fieldname'] ?? $list->sort;
        $errors = array_column(self::takeNotices($this->noticeKey()), 'text');

        if( !empty($request->param['export']) )
        {
            $export = $this->export($request, $list, $sort);

            if( $export instanceof Response ) {
                return $export;
            }

            $errors[] = $export;
        }

        // Der Export soll in keinem Link der Seite stehen
        $param = ['export' => null, 'view' => $this->viewMode($request)] + $request->param;

        ['items' => $items, 'total' => $hits] = $this->attempt('overview', fn() => cbContentOverview(
            $this->lang,
            $this->app->pdo,
            $this->app->permission,
            $param,
            $this->area->id,
            $sort,
            $list->order,
            $list->itemsPerPage,
            $list->page,
            $this->zone(),
            $this->zone(),
            null,
            $this->openPosts()
        ), ['items' => [], 'total' => 0]);

        // Die Seite gibt es nicht (mehr)
        if( $hits > 0 && !$list->pageExists($hits) ) {
            $list->forgetPage();
            return Response::redirect($this->listUrl($request));
        }

        $canClear = $list->view === 'trash' && $this->policy->canClearTrash();

        return $this->page('contentOverview.php', $this->listControls($request, $list, $hits, $canClear) + [
            'h1' => match( $list->view ) {
                'overview'     => $this->area->name,
                'searchResult' => $this->lang['headline'][$hits > 1 ? 'searchResults' : 'searchResult'],
                'trash'        => $this->lang['headline']['trash']
            },
            'toptabs' => $this->tabs($action ?? 'overview'),
            'errors' => $errors,
            'param' => $param,
            'list' => $list,
            'columns' => $columns,
            'table' => $table,
            'items' => $this->attempt('values', fn() => ( new PostColumnValues($this->app->pdo, C_TABLEPREFIX, $this->clientId, $this->lang, $_SESSION['dateFormat'], $this->app->timeFormat) )->fill($items, $table), $items),
            'hits' => $hits,
            'pagination' => $hits > $list->itemsPerPage
                ? cbPagination($this->lang, $param, $list->urlSort, $list->urlOrder, $hits, $list->page, $list->itemsPerPage, $this->baseUrl())
                : null,
            'canClear' => $canClear,
            'canSetColumnDefault' => $this->policy->canEditContainer()
        ]);
    }

    // Knöpfe und Tastenkürzel über der Liste
    private function listControls(
        Request $request,
        ListState $list,
        int $hits,
        bool $canClear
    ): array
    {
        $buttons = [];
        $script = null;

        // Bei Suchergebnissen löscht der Knopf auch die Suche
        if( $list->isChanged() || $list->view === 'searchResult' ) {
            $buttons[] = $this->resetButton(['overview' => 'resetOverview', 'searchResult' => 'resetSearch', 'trash' => 'resetTrash'][$list->view]);
        }

        if( $hits > 0 && $list->view !== 'trash' ) {
            foreach( array_keys($this->exporter()->formats()) as $format ) {
                $buttons[] = ['ghost' => true] + $this->button('export', 'white', $this->listUrl($request, ['export' => $format]));
            }
        }

        if( $canClear && $hits > 0 ) {
            $buttons[] = ['dataModal' => 'lightboxClearTrash'] + $this->button('clearTrash', 'red');
        }

        if( $list->view === 'overview' && $this->area->hasForm() && $this->area->hasWorkflow && $this->policy->canCreate() ) {
            $buttons[] = $this->button($this->type === ContainerType::Content ? 'newContent' : 'newMedia', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        return ['buttons' => $buttons, 'script' => $script];
    }

    // Auch nach den eingeblendeten Feldern lässt sich sortieren, soweit sie sich dafür eignen
    private function sortFields(
        array $table
    ): array
    {
        return [
            ...self::SORT_FIELDS,
            ...( $this->type === ContainerType::Media ? self::MEDIA_SORT_FIELDS : [] ),
            ...array_keys(array_filter($table, fn(array $column) => isset($column['field']) && !empty($column['sortable'])))
        ];
    }

    // Medien: Kacheln oder Liste. Die Auswahl steht außerhalb des Bereichs in der Session, damit "Zurücksetzen" sie nicht löscht.
    private function viewMode(
        Request $request
    ): ?string
    {
        $mode = $request->param['view'] ?? null;

        if( $this->type !== ContainerType::Media ) {
            return $mode;
        }

        if( in_array($mode, ['grid', 'list'], true) ) {
            $_SESSION['mediaView'][$this->area->id] = $mode;
        }

        return $_SESSION['mediaView'][$this->area->id] ?? 'grid';
    }

    // Aufgeklappte Beiträge
    private function openPosts(): ?array
    {
        $open = $_SESSION[$this->zone()]['overviewTree'] ?? null;

        return is_array($open) && $open ? $open : null;
    }

    // Aktuelle Ansicht mit ihrem Filter
    private function listUrl(
        Request $request,
        array $query = []
    ): string
    {
        return $this->baseUrl() .'?'. cbBuildQuery(array_filter($query + [
            'action' => $request->action,
            'container' => $this->area->id,
            'filter' => $request->param['filter'] ?? null
        ]));
    }



    // Suche ---------------------------------------------------------------------------------------

    protected function searchableFields(): array
    {
        return cbSearchFields($this->lang, $this->app->pdo, $this->app->permission, $this->zone(), $this->area->id);
    }

    // Eine neue Suche beginnt auch mit der Standard-Sortierung
    protected function forgetResults(): void
    {
        ListState::reset($this->store(), $this->storeKey(), 'searchResult');
    }



    // Export --------------------------------------------------------------------------------------

    // Exportiert werden alle Treffer der Liste, nicht nur die aktuelle Seite. Rückgabe: Datei, Weiterleitung oder Fehlermeldung
    private function export(
        Request $request,
        ListState $list,
        string $sort
    ): Response|string
    {
        if( $list->view === 'trash' || !isset($this->exporter()->formats()[$request->param['export']]) ) {
            return Response::redirect($this->listUrl($request));
        }

        $isSearch = $list->view === 'searchResult';
        $criteria = $isSearch ? cbContentOverviewCriteria($this->zone(), $request->param, $this->area->id) : [];
        $status = cbBuildStatusFilterSql($request->param['filter'] ?? null);

        try {
            $match = cbContentOverviewMatch($this->app->pdo, [$this->area->id], $criteria, $status, $this->app->access->ugcId());
            $total = cbContentOverviewMatchCount($this->app->pdo, $match);

            if( $total > CB_EXPORT_MAX_POSTS ) {
                return sprintf($this->lang['content']['exportTooMany'], $total, CB_EXPORT_MAX_POSTS);
            }

            $ids = cbContentOverviewMatchIds($this->app->pdo, $match, cbBuildSortClause($sort, 'p', $list->order));

        } catch( PDOException $e ) {
            error_log('PDO error PostListController export: '. $e->getMessage());
            return $this->lang['content']['exportError'];
        }

        return $this->exporter()->list($isSearch ? 'search' : 'overview', $ids);
    }

    private function exporter(): PostExport
    {
        return new PostExport($this->app, $this->area);
    }



    // Spalten der Übersicht und Papierkorb --------------------------------------------------------

    private function saveColumns(
        Request $request
    ): Response
    {
        // Zurück in die Ansicht, aus der gespeichert wurde
        $view = $request->post('returnAction');
        $back = $this->redirect(in_array($view, ['searchResult', 'trash'], true) ? $view : null);

        if( !$request->isSubmitted() || !$this->csrf->valid($request, 'columns', $this->area->id, idPosted: false) ) {
            return $back;
        }

        $this->app->touch();

        $scope = $request->post('scope');
        $columns = PostColumns::filter($request->post('columns'), PostColumns::available(
            $this->lang,
            $this->type === ContainerType::Media,
            $this->area->fields['view'],
            $this->area->structure['all'] === null ? null : new Structure($this->area->structure['all']['tabs'] ?? [], $this->area->structure['all']['fieldsets'] ?? [])
        ));
        $ugcId = $this->app->access->ugcId();

        // Auswahl des Benutzers speichern oder zurücksetzen
        if( $scope === 'reset' || ( $scope === 'user' && $columns ) ) {
            $this->attempt('columns', fn() => $this->columns()->saveOwn($this->area->id, $ugcId, $scope === 'reset' ? [] : $columns));
        }

        elseif( $this->policy->canEditContainer() )
        {
            // Standard des Containers speichern, danach gilt er auch für den Benutzer selbst
            if( $scope === 'container' && $columns ) {
                $this->attempt('columns', fn() => $this->columns()->saveForAll($this->area->id, $ugcId, $columns));
            }

            elseif( $scope === 'containerReset' ) {
                $this->attempt('columns', fn() => $this->columns()->saveDefault($this->area->id, []));
            }
        }

        return $back;
    }

    private function columns(): PostColumnRepository
    {
        return new PostColumnRepository($this->app->pdo, C_TABLEPREFIX, $this->clientId);
    }

    private function clear(
        Request $request
    ): Response
    {
        if( $this->policy->canClearTrash() && $request->isSubmitted() && $this->csrf->valid($request, 'clear', $this->area->id, idPosted: false) )
        {
            $this->app->touch();

            if( !( new PostService($this->app, $this->area, $this->posts) )->clearTrash($this->policy->clearsOnlyOwn()) ) {
                self::notify($this->noticeKey(), false, $this->lang['content']['error'][50]);
            }
        }

        // Leitet selbst zur Übersicht weiter, wenn der Papierkorb leer ist
        return $this->redirect('trash');
    }

    private function noticeKey(): string
    {
        return 'postList'. $this->area->id;
    }
}
