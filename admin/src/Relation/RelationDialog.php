<?php

namespace Cube\Relation;

use Cube\App;
use Cube\Container\ContainerType;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;

/* Übersicht und Suche im Auswahl-Dialog */

// Sortierung und Suche merkt sich jedes Feld getrennt: $_SESSION['relation'][Feld-ID]. Von dort liest sie auch cbContentOverview().
final class RelationDialog extends AreaController
{
    protected const AREA = 'relation';
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetSearch'   => [['search', 'searchResult'], 'search']
    ];

    private const SORT_FIELDS = ['changed', 'changedBy', 'created', 'createdBy', 'id', 'title', 'workflow'];
    private const MEDIA_SORT_FIELDS = ['filesize', 'height', 'width'];

    public function __construct(
        App $app,
        private readonly LookupField $field
    )
    {
        parent::__construct($app);
    }

    public function handle(
        Request $request
    ): Response
    {
        return match( $request->action ) {
            'search'                       => $this->canSearch() ? $this->search($request, 'relationSearch.php', containerId: $this->field->target(), fieldId: $this->field->id) : $this->redirect(),
            'resetOverview', 'resetSearch' => $this->reset($request->action),
            default                        => $this->list($request)
        };
    }

    private function list(
        Request $request
    ): Response
    {
        $isSearch = $request->action === 'searchResult';

        if( $isSearch && ( !$this->canSearch() || !$this->searchFields() ) ) {
            return $this->redirect();
        }

        foreach( ['cbBuildTable', 'cbBuildGrid', 'cbContentOverview', 'cbCreateThumbnail', 'cbPagination'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        $this->app->touch();

        $isMedia = $this->field->type() === ContainerType::Media;
        $target = $this->field->target();

        $sortFields = [...self::SORT_FIELDS, ...( $isMedia ? self::MEDIA_SORT_FIELDS : [] )];
        $list = new ListState($this->store(), $this->storeKey(), $request->param, $sortFields,
            in_array($this->field->sort, $sortFields, true) ? $this->field->sort : 'title',
            $this->field->order,
            $this->field->itemsPerPage
        );

        if( $list->redirect !== null ) {
            return $list->redirect === '' ? $this->redirect() : Response::redirect($this->baseUrl() .'?'. $list->redirect);
        }

        // Das Aufklappen braucht den Container. Aus der Adresse ist es der erste des Feldes, den der Benutzer vielleicht nicht sehen darf.
        $param = ( is_int($target) ? ['container' => $target] : [] ) + $request->param;

        ['items' => $items, 'total' => $hits] = $this->attempt('list', fn() => cbContentOverview(
            $this->lang,
            $this->app->pdo,
            $this->app->permission,
            $param,
            $target,
            $list->sort,
            $list->order,
            $list->itemsPerPage,
            $list->page,
            'relation',
            $this->zone(),
            null,
            $this->openPosts()
        ), ['items' => [], 'total' => 0]);

        // Die Seite gibt es nicht (mehr)
        if( $hits > 0 && !$list->pageExists($hits) ) {
            $list->forgetPage();
            return $this->redirect($request->action);
        }

        return $this->page('relationOverview.php', [
            'h1' => $this->lang['headline'][ !$isSearch ? 'selectPost' : ( $hits > 1 ? 'searchResults' : 'searchResult' ) ],
            'toptabs' => $this->tabs($request->action),
            'buttons' => $list->isChanged() || $isSearch ? [$this->resetButton($isSearch ? 'resetSearch' : 'resetOverview')] : [],
            'param' => $param,
            'list' => $list,
            'table' => $this->columns($isMedia),
            'items' => $items,
            'hits' => $hits,
            'isGrid' => $isMedia && ( $param['view'] ?? 'grid' ) === 'grid',
            'pagination' => $hits > $list->itemsPerPage
                ? cbPagination($this->lang, $param, $list->urlSort, $list->urlOrder, $hits, $list->page, $list->itemsPerPage, $this->baseUrl())
                : null
        ]);
    }

    private function columns(
        bool $isMedia
    ): array
    {
        $names = $this->lang['table'];

        return [
            'id'       => ['class' => 'id', 'name' => $names['id']],
            'title'    => ['class' => 'main-cell', 'link' => true, 'name' => $names['title'], 'sortable' => true],
            'workflow' => ['name' => $names['status'], 'sortable' => true]
        ] + ( $isMedia ? [
            'filesize' => ['name' => $names['filesize'], 'sortable' => true, 'type' => 'filesize'],
            'width'    => ['name' => $names['width'], 'sortable' => true, 'type' => 'dimensions'],
            'height'   => ['name' => $names['height'], 'sortable' => true, 'type' => 'dimensions']
        ] : [] );
    }

    // Aufgeklappte Beiträge, gemeinsam mit der Übersicht des Containers
    private function openPosts(): ?array
    {
        $open = $_SESSION[$this->zone()]['overviewTree'] ?? null;

        return is_array($open) && $open ? $open : null;
    }



    // Suche ---------------------------------------------------------------------------------------

    protected function canSearch(): bool
    {
        return $this->field->canSearch($this->app->access);
    }

    protected function searchableFields(): array
    {
        return cbSearchFields($this->lang, $this->app->pdo, $this->app->permission, $this->zone(), $this->field->target());
    }

    // Eine neue Suche beginnt auch mit der Standard-Sortierung
    protected function forgetResults(): void
    {
        ListState::reset($this->store(), $this->storeKey(), 'searchResult');
    }



    // Bausteine des Dialogs -----------------------------------------------------------------------

    protected function zone(): string
    {
        return $this->field->type()->value;
    }

    protected function &store(): array
    {
        $_SESSION['relation'] ??= [];

        return $_SESSION['relation'];
    }

    protected function storeKey(): string
    {
        return (string)$this->field->id;
    }

    // Seite ohne Kopf und Navigation
    protected function page(
        string $template,
        array $data
    ): Response
    {
        return Response::html($this->view()->dialog($template, $data + [
            'field' => $this->field,
            'parentId' => $this->app->param['hash'] ?? null
        ]));
    }

    // Jede Adresse des Dialogs braucht das Feld und die Kennung des Eingabefelds
    protected function url(
        ?string $action = null,
        ?int $id = null
    ): string
    {
        return $this->baseUrl() .'?'. cbBuildQuery(array_filter([
            'action' => $action,
            'field' => $this->field->id,
            'hash' => $this->app->param['hash'] ?? null,
            'lightbox' => $this->app->param['lightbox'] ?? null
        ], fn($value) => $value !== null));
    }
}
