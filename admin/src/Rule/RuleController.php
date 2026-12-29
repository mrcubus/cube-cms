<?php

namespace Cube\Rule;

use Cube\App;
use Cube\GlobalSearch\AreaSearchPage;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;
use Cube\RuleFolder\RuleFolder;
use Cube\RuleFolder\RuleFolderRepository;

/* Regeln – Ablauf je Aktion */

// Links stehen die Ordner für Regeln. Zu einem Aufruf gehört der Ordner aus der Adresse (?container=) oder der der
// gewählten Regel (?id=). Sortierung und Suche merkt sich jeder Ordner für sich: $_SESSION['rule'][Ordner].
final class RuleController extends AreaController
{
    protected const ZONE = 'rule';
    protected const AREA = 'rule';
    protected const ENTRY_TAB = 'rule';
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetSearch'   => [['search', 'searchResult'], 'search'],
        'resetTrash'    => [['trash'], 'trash']
    ];

    private const ACTIONS = ['clear', 'delete', 'deleteFinal', 'edit', 'new', 'recover', 'search', 'searchGlobal', 'searchGlobalReset', 'searchResult', 'trash'];

    private readonly RuleRepository $rules;
    private readonly RuleFolderRepository $folders;
    private readonly RulePolicy $policy;
    private readonly RuleService $service;
    private readonly RuleOverview $overview;

    // Sichtbare Ordner aus der Datenbank und der gewählte Ordner, null = keiner
    private array $visible = [];
    private ?RuleFolder $folder = null;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $clientId = (int)( $app->permission['clientId'] ?? 0 );

        $this->rules = new RuleRepository($app->pdo, C_TABLEPREFIX, $clientId);
        $this->folders = new RuleFolderRepository($app->pdo, C_TABLEPREFIX, $clientId);
        $this->policy = new RulePolicy($app->access);
        $this->service = new RuleService($this->rules, $app->access, $app->lang);
        $this->overview = new RuleOverview($app->pdo, C_TABLEPREFIX, $clientId);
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
        $rule = null;

        // Eine bestimmte Regel
        if( $request->id )
        {
            $rule = $this->attempt('find', fn() => $this->rules->find($request->id));

            if( !$rule ) {
                return $this->toDashboard();
            }

            $folderId = $rule->folderId;
        }

        $this->visible = $this->attempt('folders', fn() => $this->rules->folders($this->policy->visibleFolders()), []);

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

        if( $rule ) {
            return match( $action ) {
                'edit'                  => $this->edit($request, $rule),
                'delete', 'deleteFinal' => $this->delete($request, $rule),
                default                 => $this->show($request, $rule)
            };
        }

        return match( $action ) {
            null, 'searchResult', 'trash'                => $this->list($request),
            'new'                                        => $this->create($request),
            'search'                                     => $this->canSearch() ? $this->search($request, 'ruleSearch.php', containerId: $folderId) : $this->toStart(),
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
            return $this->page('ruleDashboard.php', []);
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

        $list = new ListState($this->store(), $this->storeKey(), $request->param, RuleOverview::SORT_FIELDS,
            $this->folder->sort ?? 'name',
            $this->folder->order ?? 'asc',
            $this->folder->itemsPerPage ?? 25
        );

        if( $list->redirect !== null ) {
            return Response::redirect($this->baseUrl() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $filter = in_array($request->param['filter'] ?? null, RuleOverview::FILTERS, true) ? $request->param['filter'] : null;

        ['items' => $items, 'total' => $hits] = $this->attempt('overview',
            fn() => $this->overview->page($this->folder->id, $list, $filter, $list->view === 'searchResult' ? $this->searchFields() : [], $this->lang),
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
            $buttons[] = $this->button('newRule', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $canClear ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('ruleOverview.php', [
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
            'table' => RuleOverview::columns($this->lang),
            'canClear' => $canClear
        ]);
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
        Rule $rule
    ): Response
    {
        $this->app->touch();

        $errors = array_column(self::takeNotices(self::ZONE . $rule->id), 'text');
        $canRestore = $this->policy->canRestore($rule);

        if( $canRestore && $this->csrf->valid($request, 'recover', $rule->id) )
        {
            $error = $this->restore($rule);

            if( $error === null ) {
                return $this->redirect();
            }

            $errors[] = $error;
        }

        $canEdit = $this->policy->canEdit($rule);
        $canDelete = $this->policy->canDelete($rule);
        $deleteAction = $this->deleteAction($rule);

        $buttons = [];

        if( $canRestore ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        if( $canDelete ) {
            $buttons[] = ['dataModal' => $deleteAction === 'delete' ? 'lightboxDelete' : 'lightboxDeleteFinal', 'ghost' => !$rule->deleted]
                + $this->button($rule->deleted ? 'deleteFinal' : 'delete', 'red');
        }

        if( $canEdit ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $rule->id), 'pencil');
        }

        include_once C_BACKEND_PATH .'function/function.cbAutolink.php';

        $unknown = ['date' => null, 'ugcId' => null];

        return $this->page('ruleView.php', [
            'h1' => $rule->name,
            'toptabs' => $rule->deleted ? $this->tabs('trash') : $this->tabs(null, $rule->id),
            'buttons' => $buttons,
            'script' => $canEdit ? cbShortcut('e', $this->url('edit', $rule->id)) : null,
            'errors' => $errors,
            'access' => $this->app->access,
            'rule' => $rule,
            'code' => $this->code($rule),
            'containers' => $this->service->containers(),
            'history' => $this->attempt('history', fn() => $this->rules->history($rule->id), ['created' => $unknown, 'changed' => $unknown]),
            'canDelete' => $canDelete,
            'canRestore' => $canRestore,
            'deleteAction' => $deleteAction
        ]);
    }

    // Rückgabe: null = wiederhergestellt, sonst die Meldung
    private function restore(
        Rule $rule
    ): ?string
    {
        // null = Abfrage fehlgeschlagen
        $taken = $this->attempt('name', fn() => $this->rules->nameTaken($rule->name, $rule->id));

        if( $taken ) {
            return $this->lang['rule']['error'][3];
        }

        return $taken === false && $this->attempt('restore', function() use ( $rule ): bool {
            $this->rules->restore($rule->id, $this->app->access->ugcId());
            return true;
        }, false) ? null : $this->lang['user']['error'][25];
    }

    // Code der Regel als eingefärbtes HTML, null = kein gültiger
    private function code(
        Rule $rule
    ): ?string
    {
        $code = RuleCode::read(RuleCode::path((int)$this->app->permission['clientId'], $rule->function), $rule->function);

        if( $code === null ) {
            return null;
        }

        include_once C_BACKEND_PATH .'function/function.cbTokenizer.php';

        return cbTokenizer($this->app->pdo, $this->app->permission, $code)['code'];
    }



    // Neu und bearbeiten --------------------------------------------------------------------------

    private function create(
        Request $request
    ): Response
    {
        return $this->policy->canCreate($this->folder->id) ? $this->form($request, null) : $this->toStart();
    }

    private function edit(
        Request $request,
        Rule $rule
    ): Response
    {
        return $this->policy->canEdit($rule) ? $this->form($request, $rule) : $this->toStart();
    }

    // Maske anzeigen oder speichern, $rule null = neue Regel
    private function form(
        Request $request,
        ?Rule $rule
    ): Response
    {
        $this->app->touch();

        $action = $rule ? 'edit' : 'new';
        $back = $this->url(null, $rule?->id);
        $folders = $rule ? $this->moveTargets() : [];

        if( $request->isSubmitted() )
        {
            // Eine neue Regel hat noch keine ID, der Hash gilt dort für den Ordner
            if( !$this->csrf->valid($request, $action, $rule->id ?? $this->folder->id, $rule !== null) ) {
                return Response::redirect($back);
            }

            $form = $this->service->save($rule, $this->folder->id, $folders, $request->postArray('rule'));

            // Gespeichert
            if( is_int($form) ) {
                return $this->redirect(null, $form);
            }
        }

        else
        {
            $form = $this->service->form($rule, $folders);

            // Eine neue Regel beginnt im ersten Tab
            if( !$rule ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        $usable = RuleCode::directoryUsable();

        return $this->page('ruleEdit.php', [
            'h1' => $rule ? $rule->name : $this->lang['headline']['ruleNew'],
            'toptabs' => $this->tabs($rule ? null : 'new', $rule?->id),
            'buttons' => $usable ? [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ] : [],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $usable ? $form->errors : [$this->lang['rule']['error'][8]],
            'formUrl' => $this->url($action, $rule?->id),
            'folder' => $this->folder,
            'rule' => $rule,
            'form' => $form,
            'usable' => $usable
        ]);
    }

    // Ordner, in die der Benutzer eine Regel verschieben darf: [ID => ['title' => ..., 'depth' => ...]]
    private function moveTargets(): array
    {
        $tree = self::tree(array_filter($this->visible, fn(array $folder) => $this->policy->canCreate((int)$folder['id'])), $this->lang);

        return cbBuildFlatParentArray($tree);
    }



    // Löschen -------------------------------------------------------------------------------------

    // In den Papierkorb verschieben oder endgültig löschen, je nachdem was die Seite der Regel angeboten hat
    private function delete(
        Request $request,
        Rule $rule
    ): Response
    {
        if( $request->action !== $this->deleteAction($rule) || !$this->policy->canDelete($rule) || !$this->csrf->valid($request, $request->action, $rule->id) ) {
            return $this->toStart();
        }

        $this->app->touch();

        $done = $this->attempt('delete', function() use ( $request, $rule ): bool
        {
            if( $request->action === 'delete' ) {
                $this->rules->moveToTrash($rule->id, $this->app->access->ugcId());
            } else {
                $this->rules->delete($rule->id);
            }

            return true;
        }, false);

        if( !$done ) {
            self::notify(self::ZONE . $rule->id, false, $this->lang['user']['error'][25]);
            return $this->redirect(null, $rule->id);
        }

        return $this->redirect($rule->deleted ? 'trash' : null);
    }

    // Aus dem Papierkorb oder ohne Papierkorb im Ordner wird endgültig gelöscht
    private function deleteAction(
        Rule $rule
    ): string
    {
        return $rule->deleted || !$this->folder->hasTrash() ? 'deleteFinal' : 'delete';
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
            $this->rules->clearTrash($this->folder->id);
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
        $icon = cbRenderSvg(C_BACKEND_PATH .'img/icon/status-change.svg');

        $tree = self::tree(array_map(fn(array $folder) => $folder + [
            'active' => (int)$folder['id'] === $this->folder?->id,
            'icon' => $icon,
            'url' => $this->baseUrl() .'?'. cbBuildQuery(['container' => $folder['id']])
        ], $this->visible), $this->lang);

        $searching = $this->folder === null && ( $this->app->param['action'] ?? null ) === 'searchGlobal';

        return [
            'navMain' => self::ZONE,
            'navSub' => [
                'headline' => $this->lang['navMain']['ruleContainers'],
                'items' => AreaSearchPage::navigation($this->app, self::ZONE, $this->baseUrl(), $tree, $searching)
            ]
        ];
    }

    // Dazu ein Reiter zum Bearbeiten des Ordners
    protected function tabs(
        ?string $active,
        ?int $id = null
    ): array
    {
        $tabs = parent::tabs($active, $id);

        if( $this->policy->canEditFolder() ) {
            $tabs[] = $this->tab('editRuleContainer', C_BACKEND_URL .'settingsRule/?'. cbBuildQuery(['id' => $this->folder->id]), false);
        }

        return $tabs;
    }

    // Ohne Regel gehört zu jeder Adresse der Ordner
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
        return $this->attempt('trash', fn() => $this->rules->hasTrash($this->folder->id), false);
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
