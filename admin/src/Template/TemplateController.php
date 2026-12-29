<?php

namespace Cube\Template;

use Cube\App;
use Cube\GlobalSearch\AreaSearchPage;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;
use Cube\TemplateFolder\TemplateFolder;
use Cube\TemplateFolder\TemplateFolderRepository;

/* Templates und Abfragen – Ablauf je Aktion */

// Links stehen die Ordner für Templates. Zu einem Aufruf gehört der Ordner aus der Adresse (?container=) oder der des
// gewählten Eintrags (?id=). Sortierung und Suche merkt sich jeder Ordner für sich: $_SESSION['template'][Ordner].
final class TemplateController extends AreaController
{
    protected const ZONE = 'template';
    protected const AREA = 'template';
    protected const ENTRY_TAB = 'template';
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetSearch'   => [['search', 'searchResult'], 'search'],
        'resetTrash'    => [['trash'], 'trash']
    ];

    private const ACTIONS = ['clear', 'delete', 'deleteFinal', 'edit', 'newQuery', 'newTemplate', 'recover', 'search', 'searchGlobal', 'searchGlobalReset', 'searchResult', 'trash', 'version', 'versions'];

    private readonly TemplateRepository $templates;
    private readonly TemplateFolderRepository $folders;
    private readonly TemplatePolicy $policy;
    private readonly TemplateService $service;
    private readonly TemplateOverview $overview;
    private readonly TemplateFiles $files;

    // Sichtbare Ordner aus der Datenbank und der gewählte Ordner, null = keiner
    private array $visible = [];
    private ?TemplateFolder $folder = null;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $clientId = (int)( $app->permission['clientId'] ?? 0 );

        $this->templates = new TemplateRepository($app->pdo, C_TABLEPREFIX, $clientId);
        $this->folders = new TemplateFolderRepository($app->pdo, C_TABLEPREFIX, $clientId);
        $this->policy = new TemplatePolicy($app->access);
        $this->files = new TemplateFiles(C_TEMPLATE_PATH, $clientId);
        $this->service = new TemplateService($this->templates, $this->files, $this->policy, $app->access, $app->lang, $app->pdo, $clientId);
        $this->overview = new TemplateOverview($app->pdo, C_TABLEPREFIX, $clientId);
    }

    public function handle(
        Request $request
    ): Response
    {
        $action = $request->action;

        if( !$this->policy->canEnter() || !in_array($action, [null, ...self::ACTIONS, ...array_keys(self::RESETS)], true) ) {
            return $this->toDashboard();
        }

        $folderId = (int)( $request->param['container'] ?? 0 ) ?: null;
        $template = null;

        // Ein bestimmtes Template oder eine Abfrage
        if( $request->id )
        {
            $template = $this->attempt('find', fn() => $this->templates->find($request->id));

            if( !$template ) {
                return $this->toDashboard();
            }

            $folderId = $template->folderId;
        }

        $this->visible = $this->attempt('folders', fn() => $this->templates->folders($this->policy->visibleFolders()), []);

        if( $folderId === null ) {
            return $this->withoutFolder($request);
        }

        // Ausgeblendete oder gelöschte Ordner und die ohne Recht sind nicht dabei
        if( !in_array($folderId, array_map('intval', array_column($this->visible, 'id')), true) ) {
            return $this->toDashboard();
        }

        $this->folder = $this->attempt('folder', fn() => $this->folders->find($folderId));

        if( !$this->folder ) {
            return $this->toStart();
        }

        if( $template ) {
            return match( $action ) {
                'edit'                  => $this->edit($request, $template),
                'delete', 'deleteFinal' => $this->delete($request, $template),
                'versions'              => $this->versions($template),
                'version'               => $this->version($request, $template),
                default                 => $this->show($request, $template)
            };
        }

        return match( $action ) {
            null, 'searchResult', 'trash'                => $this->list($request),
            'newTemplate', 'newQuery'                    => $this->create($request),
            'search'                                     => $this->canSearch() ? $this->search($request, 'templateSearch.php', containerId: $folderId) : $this->toStart(),
            'clear'                                      => $this->clear($request),
            'resetOverview', 'resetSearch', 'resetTrash' => $this->reset($action),
            default                                      => $this->toStart()
        };
    }

    // Startseite des Bereichs und die Suche über alle Ordner
    private function withoutFolder(
        Request $request
    ): Response
    {
        if( $request->action === null ) {
            return $this->page('templateDashboard.php', []);
        }

        return in_array($request->action, ['searchGlobal', 'searchGlobalReset'], true) ? $this->searchGlobal($request) : $this->toStart();
    }



    // Übersicht, Suchergebnisse, Papierkorb -------------------------------------------------------

    private function list(
        Request $request
    ): Response
    {
        $action = $request->action;

        if( $action === 'searchResult' && ( !$this->canSearch() || !$this->searchFields() ) ) {
            return $this->toStart();
        }

        if( $action === 'trash' && !$this->hasTrash() ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($this->store(), $this->storeKey(), $request->param, TemplateOverview::SORT_FIELDS,
            $this->folder->sort ?? 'label',
            $this->folder->order ?? 'asc',
            $this->folder->itemsPerPage ?? 25
        );

        if( $list->redirect !== null ) {
            return Response::redirect($this->baseUrl() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $filter = in_array($request->param['filter'] ?? null, TemplateOverview::FILTERS, true) ? $request->param['filter'] : null;

        ['items' => $items, 'total' => $hits] = $this->attempt('overview',
            fn() => $this->overview->page($this->folder->id, $list, $filter, $list->view === 'searchResult' ? $this->searchCriteria() : [], $this->lang),
            ['items' => [], 'total' => 0]
        );

        // Die Seite gibt es nicht (mehr)
        if( $hits > 0 && !$list->pageExists($hits) ) {
            $list->forgetPage();
            return Response::redirect($this->baseUrl() .'?'. cbBuildQuery(array_filter(['action' => $action, 'filter' => $filter, 'container' => $this->folder->id])));
        }

        $buttons = [];
        $script = null;
        $canClear = $list->view === 'trash' && $this->policy->canClearTrash($this->folder->id);

        // Bei Suchergebnissen löscht der Knopf auch die Suche
        if( $list->isChanged() || $list->view === 'searchResult' ) {
            $buttons[] = $this->resetButton(['overview' => 'resetOverview', 'searchResult' => 'resetSearch', 'trash' => 'resetTrash'][$list->view]);
        }

        if( $list->view === 'overview' && $this->policy->canCreate($this->folder->id) )
        {
            $buttons[] = $this->button('newQuery', 'blue', $this->url('newQuery'), 'database-plus');
            $buttons[] = $this->button('newTemplate', 'blue', $this->url('newTemplate'), 'code');
            $script = cbShortcut('n', $this->url('newTemplate'));
        }

        elseif( $canClear ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('templateOverview.php', [
            'h1' => match( $list->view ) {
                'overview'     => $this->folder->name,
                'searchResult' => $this->lang['headline'][$hits > 1 ? 'searchResults' : 'searchResult'],
                'trash'        => $this->lang['headline']['trash']
            },
            'toptabs' => $this->tabs($action),
            'buttons' => $buttons,
            'script' => $script,
            'errors' => array_column(self::takeNotices(self::ZONE .'Folder'. $this->folder->id), 'text'),
            'folder' => $this->folder,
            'list' => $list,
            'filter' => $filter,
            'items' => $items,
            'hits' => $hits,
            'pagination' => $hits > $list->itemsPerPage
                ? cbPagination($this->lang, $request->param, $list->urlSort, $list->urlOrder, $hits, $list->page, $list->itemsPerPage, $this->baseUrl())
                : null,
            'table' => TemplateOverview::columns($this->lang),
            'canClear' => $canClear
        ]);
    }

    // Aktive Suche für die Übersicht
    private function searchCriteria(): array
    {
        $search = $this->searchFields();

        // Der Code steht in Dateien: Suche danach durch die IDs der Treffer ersetzen
        if( CodeSearch::isNeeded($search) )
        {
            $codes = [];

            foreach( $this->overview->files($this->folder->id) as $id => $random ) {
                $codes[$id] = $this->files->read($id, (string)$random) ?? '';
            }

            $search = CodeSearch::resolve($search, $codes);
        }

        return $search;
    }

    // Suchen braucht ein eigenes Recht für den Ordner
    protected function canSearch(): bool
    {
        return $this->policy->canSearch($this->folder->id);
    }

    // Eine neue Suche beginnt auch mit der Standard-Sortierung
    protected function forgetResults(): void
    {
        ListState::reset($this->store(), $this->storeKey(), 'searchResult');
    }



    // Lesen und wiederherstellen ------------------------------------------------------------------

    private function show(
        Request $request,
        Template $template
    ): Response
    {
        $this->app->touch();

        $errors = array_column(self::takeNotices(self::ZONE . $template->id), 'text');
        $canRestore = $this->policy->canRestore($template);

        if( $canRestore && $this->csrf->valid($request, 'recover', $template->id) )
        {
            $error = $this->restore($template);

            if( $error === null ) {
                return $this->redirect();
            }

            $errors[] = $error;
        }

        $canEdit = $this->policy->canEdit($template);
        $canDelete = $this->policy->canDelete($template);
        $deleteAction = $this->deleteAction($template);

        $buttons = [];

        if( $canRestore ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        if( $canDelete ) {
            $buttons[] = ['dataModal' => $deleteAction === 'delete' ? 'lightboxDelete' : 'lightboxDeleteFinal', 'ghost' => !$template->deleted]
                + $this->button($template->deleted ? 'deleteFinal' : 'delete', 'red');
        }

        if( !$template->deleted && !$template->isQuery ) {
            $buttons[] = ['target' => '_blank'] + $this->button('preview', 'white', C_FRONTEND_URL .'?'. cbBuildQuery(['client' => $this->app->permission['clientId'], 'template' => $template->filename]));
        }

        if( $canEdit ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $template->id), 'pencil');
        }

        return $this->entry($template, null, [
            'toptabs' => $template->deleted ? $this->tabs('trash') : $this->tabs(null, $template->id),
            'buttons' => $buttons,
            'script' => $canEdit ? cbShortcut('e', $this->url('edit', $template->id)) : null,
            'errors' => $errors,
            'canDelete' => $canDelete,
            'canRestore' => $canRestore,
            'deleteAction' => $deleteAction
        ]);
    }

    // Seite mit allen Angaben des Eintrags oder eines früheren Stands ($version)
    private function entry(
        Template $template,
        ?Template $version,
        array $data
    ): Response
    {
        include_once C_BACKEND_PATH .'function/function.cbAutolink.php';

        $shown = $version ?? $template;
        $unknown = ['date' => null, 'ugcId' => null];
        $code = ['code' => '', 'linkedTemplates' => []];

        if( !$shown->isQuery )
        {
            // Färbt den Code ein und verlinkt darin andere Templates und Abfragen
            include_once C_BACKEND_PATH .'function/function.cbTokenizer.php';
            $code = cbTokenizer($this->app->pdo, $this->app->permission, $this->service->code($shown));
        }

        $linked = $this->attempt('linked', fn() => $this->templates->named(array_values(array_unique($code['linkedTemplates']))), []);

        return $this->page($shown->isQuery ? 'queryView.php' : 'templateView.php', $data + [
            'h1' => $shown->label,
            'access' => $this->app->access,
            'policy' => $this->policy,
            'folder' => $this->folder,
            'template' => $shown,
            'version' => $version?->version,
            'code' => $code['code'],
            'linked' => [
                'template' => array_filter($linked, fn(array $entry) => $entry['type'] === 'code'),
                'query' => array_filter($linked, fn(array $entry) => $entry['type'] === 'query')
            ],
            'containers' => $this->service->containers(),
            'history' => $this->attempt('history',
                fn() => $version ? $this->templates->versionHistory($version->versionId) : $this->templates->history($template->id),
                ['created' => $unknown, 'changed' => $unknown]
            )
        ]);
    }

    // Rückgabe: null = wiederhergestellt, sonst die Meldung
    private function restore(
        Template $template
    ): ?string
    {
        // null = Abfrage fehlgeschlagen
        $taken = $this->attempt('filename', fn() => $this->service->taken($template->filename, $template->id) ?? false);

        if( $taken ) {
            return $taken;
        }

        return $taken === false && $this->attempt('restore', function() use ( $template ): bool {
            $this->templates->restore($template->id, $this->app->access->ugcId());
            return true;
        }, false) ? null : $this->lang['user']['error'][25];
    }



    // Versionen -----------------------------------------------------------------------------------

    private function versions(
        Template $template
    ): Response
    {
        if( !$this->policy->canEdit($template) ) {
            return $this->redirect(null, $template->id);
        }

        $this->app->touch();

        return $this->page('templateVersions.php', [
            'h1' => $this->lang['headline']['templateVersions'],
            'toptabs' => $this->tabs('versions', $template->id),
            'buttons' => [['ghost' => true] + $this->button('close', 'white', $this->url(null, $template->id))],
            'template' => $template,
            'versions' => $this->attempt('versions', fn() => $this->templates->versions($template->id), [])
        ]);
    }

    // Früheren Stand ansehen oder wiederherstellen
    private function version(
        Request $request,
        Template $template
    ): Response
    {
        if( !$this->policy->canEdit($template) ) {
            return $this->redirect(null, $template->id);
        }

        $version = $this->attempt('version', fn() => $this->templates->version($template->id, (int)( $request->param['version'] ?? 0 )));

        if( !$version ) {
            return $this->redirect('versions', $template->id);
        }

        $this->app->touch();

        $errors = [];

        if( $this->csrf->valid($request, 'version', $template->id) )
        {
            $error = $this->service->restoreVersion($template, $version, $this->folder);

            if( $error === null ) {
                return $this->redirect(null, $template->id);
            }

            $errors[] = $error;
        }

        return $this->entry($template, $version, [
            'toptabs' => $this->tabs('versions', $template->id),
            'buttons' => [
                ['ghost' => true] + $this->button('versionOverview', 'white', $this->url('versions', $template->id), 'arrow-left'),
                ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white')
            ],
            'script' => null,
            'errors' => $errors,
            'canDelete' => false,
            'canRestore' => true,
            'deleteAction' => null
        ]);
    }



    // Neu und bearbeiten --------------------------------------------------------------------------

    private function create(
        Request $request
    ): Response
    {
        return $this->policy->canCreate($this->folder->id) ? $this->form($request, null, $request->action === 'newQuery') : $this->toStart();
    }

    private function edit(
        Request $request,
        Template $template
    ): Response
    {
        return $this->policy->canEdit($template) ? $this->form($request, $template, $template->isQuery) : $this->toStart();
    }

    // Maske anzeigen oder speichern, $template null = neuer Eintrag
    private function form(
        Request $request,
        ?Template $template,
        bool $isQuery
    ): Response
    {
        $this->app->touch();

        $action = $template ? 'edit' : ( $isQuery ? 'newQuery' : 'newTemplate' );
        $back = $this->url(null, $template?->id);
        $folders = $template ? $this->moveTargets() : [];

        $usable = $this->files->usable();

        if( $usable && $request->isSubmitted() )
        {
            // Ein neuer Eintrag hat noch keine ID, der Hash gilt dort für den Ordner
            if( !$this->csrf->valid($request, $action, $template->id ?? $this->folder->id, $template !== null) ) {
                return Response::redirect($back);
            }

            $form = $this->service->save($template, $isQuery, $this->folder, $folders, $request->postArray('template'));

            // Gespeichert
            if( is_int($form) ) {
                return $this->redirect(null, $form);
            }
        }

        else
        {
            $form = $this->service->form($template, $isQuery, $this->folder, $folders);

            // Ein neuer Eintrag beginnt im ersten Tab
            if( !$template ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        return $this->page($isQuery ? 'queryEdit.php' : 'templateEdit.php', [
            'h1' => $template ? $template->label : $this->lang['headline'][$isQuery ? 'queryNew' : 'templateNew'],
            'toptabs' => $this->tabs($template ? null : $action, $template?->id),
            'buttons' => $usable ? [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ] : [],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $usable ? $form->errors : [$this->lang['template']['error'][9]],
            'formUrl' => $this->url($action, $template?->id),
            'folder' => $this->folder,
            'template' => $template,
            'form' => $form,
            'usable' => $usable
        ]);
    }

    // Ordner, in die der Benutzer etwas verschieben darf: [ID => ['title' => ..., 'depth' => ...]]
    private function moveTargets(): array
    {
        $tree = self::tree(array_filter($this->visible, fn(array $folder) => $this->policy->canCreate((int)$folder['id'])), $this->lang);

        return cbBuildFlatParentArray($tree);
    }



    // Löschen -------------------------------------------------------------------------------------

    // In den Papierkorb verschieben oder endgültig löschen, je nachdem was die Seite des Eintrags angeboten hat
    private function delete(
        Request $request,
        Template $template
    ): Response
    {
        if( $request->action !== $this->deleteAction($template) || !$this->policy->canDelete($template) || !$this->csrf->valid($request, $request->action, $template->id) ) {
            return $this->toStart();
        }

        $this->app->touch();

        $done = $this->attempt('delete', function() use ( $request, $template ): bool
        {
            if( $request->action === 'delete' ) {
                $this->templates->moveToTrash($template->id, $this->app->access->ugcId());
            } else {
                $this->files->delete($this->templates->delete($template->id));
            }

            return true;
        }, false);

        if( !$done ) {
            self::notify(self::ZONE . $template->id, false, $this->lang['user']['error'][25]);
            return $this->redirect(null, $template->id);
        }

        return $this->redirect($template->deleted ? 'trash' : null);
    }

    // Aus dem Papierkorb oder ohne Papierkorb im Ordner wird endgültig gelöscht
    private function deleteAction(
        Template $template
    ): string
    {
        return $template->deleted || !$this->folder->hasTrash() ? 'deleteFinal' : 'delete';
    }

    // Papierkorb des Ordners leeren
    private function clear(
        Request $request
    ): Response
    {
        if( !$this->policy->canClearTrash($this->folder->id) || !$this->csrf->valid($request, 'clear', $this->folder->id) ) {
            return $this->toStart();
        }

        $this->app->touch();

        $done = $this->attempt('clear', function(): bool {
            $this->files->delete($this->templates->clearTrash($this->folder->id));
            return true;
        }, false);

        if( !$done ) {
            self::notify(self::ZONE .'Folder'. $this->folder->id, false, $this->lang['user']['error'][25]);
        }

        return $this->redirect($done ? null : 'trash');
    }



    // Ordner und Bausteine der Seiten -------------------------------------------------------------

    private static function tree(
        array $folders,
        array $lang
    ): array
    {
        include_once C_BACKEND_PATH .'function/function.cbBuildNestedParentArray.php';

        $tree = cbBuildNestedParentArray($folders, $lang);
        cbSortNestedParentArray($tree, 'title', 'asc');

        return $tree;
    }

    protected function navigation(): array
    {
        $icon = cbRenderSvg(C_BACKEND_PATH .'img/icon/folder-code.svg');

        $tree = self::tree(array_map(fn(array $folder) => $folder + [
            'active' => (int)$folder['id'] === $this->folder?->id,
            'icon' => $icon,
            'url' => $this->baseUrl() .'?'. cbBuildQuery(['container' => $folder['id']])
        ], $this->visible), $this->lang);

        $searching = $this->folder === null && ( $this->app->param['action'] ?? null ) === 'searchGlobal';

        return [
            'navMain' => self::ZONE,
            'navSub' => [
                'headline' => $this->lang['navMain']['template'],
                'items' => AreaSearchPage::navigation($this->app, self::ZONE, $this->baseUrl(), $tree, $searching)
            ]
        ];
    }

    // Dazu Reiter für die Versionen des Eintrags und zum Bearbeiten des Ordners
    protected function tabs(
        ?string $active,
        ?int $id = null
    ): array
    {
        $tabs = parent::tabs($active, $id);

        // Gleich nach dem Reiter des Eintrags selbst
        if( $id !== null && $this->policy->canEditIn($this->folder->id) && $this->attempt('hasVersions', fn() => $this->templates->hasVersions($id), false) ) {
            array_splice($tabs, 2, 0, [$this->tab('versions', $this->url('versions', $id), $active === 'versions')]);
        }

        if( $active === 'versions' ) {
            $tabs[1]['active'] = false;
        }

        if( $this->policy->canEditFolder() ) {
            $tabs[] = $this->tab('editTemplateContainer', C_BACKEND_URL .'settingsTemplate/?'. cbBuildQuery(['id' => $this->folder->id]), false);
        }

        return $tabs;
    }

    // Ohne Eintrag gehört zu jeder Adresse der Ordner
    protected function url(
        ?string $action = null,
        ?int $id = null
    ): string
    {
        return $this->baseUrl() .'?'. cbBuildQuery(array_filter([
            'action' => $action,
            'id' => $id,
            'container' => $id === null ? $this->folder->id : null
        ], fn($value) => $value !== null));
    }

    // Startseite des Bereichs ohne Ordner
    private function toStart(): Response
    {
        return Response::redirect($this->baseUrl());
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->templates->hasTrash($this->folder->id), false);
    }

    protected function &store(): array
    {
        $_SESSION[self::ZONE] ??= [];

        return $_SESSION[self::ZONE];
    }

    protected function storeKey(): string
    {
        return (string)$this->folder->id;
    }
}
