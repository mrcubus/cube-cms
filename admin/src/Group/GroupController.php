<?php

namespace Cube\Group;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;
use Cube\Role\RoleRepository;

/* EINSTELLUNGEN: Gruppen – Ablauf je Aktion */

final class GroupController extends AreaController
{
    protected const ZONE = 'settingsGroup';
    protected const AREA = 'group';
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetSearch'   => [['search', 'searchResult'], 'search'],
        'resetTrash'    => [['trash'], 'trash']
    ];

    private readonly GroupRepository $groups;
    private readonly RoleRepository $roles;
    private readonly GroupPolicy $policy;
    private readonly GroupService $service;
    private readonly GroupOverview $overview;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $clientId = (int)( $app->permission['clientId'] ?? 0 );

        $this->groups = new GroupRepository($app->pdo, C_TABLEPREFIX, $clientId);
        $this->roles = new RoleRepository($app->pdo, C_TABLEPREFIX, $clientId);
        $this->policy = new GroupPolicy($app->access);
        $this->service = new GroupService($this->groups, $this->roles, $app->access, $app->lang);
        $this->overview = new GroupOverview($app->pdo, C_TABLEPREFIX, $clientId);
    }

    public function handle(
        Request $request
    ): Response
    {
        $action = $request->action;
        $known = [null, 'clear', 'delete', 'deleteFinal', 'edit', 'new', 'recover', 'search', 'searchResult', 'trash', ...array_keys(self::RESETS)];

        if( !$this->policy->canView() || !in_array($action, $known, true) ) {
            return $this->toDashboard();
        }

        // Eine bestimmte Gruppe
        if( $request->id !== null )
        {
            $group = $this->attempt('find', fn() => $this->groups->find($request->id));

            if( !$group ) {
                return $this->toDashboard();
            }

            return $action === 'edit' ? $this->edit($request, $group) : $this->show($request, $group);
        }

        return match( $action ) {
            null, 'searchResult', 'trash' => $this->list($request),
            'new'                         => $this->create($request),
            'search'                      => $this->search($request, 'groupSearch.php', 'terminal-2'),
            'delete', 'deleteFinal'       => $this->delete($request),
            'clear'                       => $this->clear($request),
            'edit', 'recover'             => $this->redirect(),
            default                       => $this->reset($action)
        };
    }



    // Übersicht, Suchergebnisse, Papierkorb -------------------------------------------------------

    private function list(
        Request $request
    ): Response
    {
        $action = $request->action;

        // Ohne Suche keine Ergebnisse, ohne gelöschte Gruppen kein Papierkorb
        if( ( $action === 'searchResult' && !$this->searchFields() ) || ( $action === 'trash' && !$this->hasTrash() ) ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($_SESSION, self::ZONE, $request->param, GroupOverview::SORT_FIELDS);

        if( $list->redirect !== null ) {
            return Response::redirect($this->url() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $filter = in_array($request->param['filter'] ?? null, GroupOverview::FILTERS, true) ? $request->param['filter'] : null;

        ['items' => $items, 'total' => $hits] = $this->attempt('overview', fn() => $list->view === 'overview' && $filter === null
            ? $this->overview->tree($list, self::openGroups())
            : $this->overview->flat($list, $filter, $list->view === 'searchResult' ? $this->searchFields() : []),
        ['items' => [], 'total' => 0]);

        // Die Seite gibt es nicht (mehr)
        if( $hits > 0 && !$list->pageExists($hits) ) {
            $list->forgetPage();
            return $this->redirect();
        }

        $buttons = [];
        $script = null;

        // Bei Suchergebnissen löscht der Knopf auch die Suche
        if( $list->isChanged() || $list->view === 'searchResult' ) {
            $buttons[] = $this->resetButton(['overview' => 'resetOverview', 'searchResult' => 'resetSearch', 'trash' => 'resetTrash'][$list->view]);
        }

        if( $list->view === 'overview' && $this->policy->canCreate() )
        {
            $buttons[] = $this->button('newGroup', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $list->view === 'trash' && $this->policy->canClearTrash() ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('groupOverview.php', [
            'h1' => $this->lang['headline'][[
                'overview' => 'groups',
                'searchResult' => $hits > 1 ? 'searchResults' : 'searchResult',
                'trash' => 'trash'
            ][$list->view]],
            'toptabs' => $this->tabs($action),
            'buttons' => $buttons,
            'script' => $script,
            'list' => $list,
            'filter' => $filter,
            'items' => $items,
            'hits' => $hits,
            'pagination' => $hits > $list->itemsPerPage
                ? cbPagination($this->lang, $request->param, $list->urlSort, $list->urlOrder, $hits, $list->page, $list->itemsPerPage, $this->url())
                : null,
            'table' => GroupOverview::columns($this->lang)
        ]);
    }

    // Untergruppen für das Aufklappen in der Übersicht (Ajax\TreePart), null = kein Zugriff
    public function toggle(
        int $id
    ): ?array
    {
        if( !$this->policy->canView() ) {
            return null;
        }

        $_SESSION[self::ZONE]['overviewTree'][$id] = 1;

        return $this->attempt('toggle', fn() => $this->overview->branch($id, self::openGroups()), []);
    }

    // Aufgeklappte Gruppen: [ID => 1]
    private static function openGroups(): array
    {
        $open = $_SESSION[self::ZONE]['overviewTree'] ?? null;

        return is_array($open) ? $open : [];
    }

    // Eine neue Suche beginnt auch mit der Standard-Sortierung
    protected function forgetResults(): void
    {
        unset($_SESSION[self::ZONE]['searchResult']);
    }



    // Lesen und wiederherstellen ------------------------------------------------------------------

    private function show(
        Request $request,
        Group $group
    ): Response
    {
        $this->app->touch();

        $errors = [];

        if( $this->csrf->valid($request, 'recover', $group->id) && $this->policy->canRestore($group) )
        {
            // Gibt es inzwischen eine andere Gruppe mit dem Namen? (null = Abfrage fehlgeschlagen)
            $taken = $this->attempt('name', fn() => $this->groups->nameTaken($group->name, $group->id));

            if( $taken === false ) {
                $this->attempt('restore', fn() => $this->groups->restore($group->id, $this->app->access->ugcId()));
                return $this->redirect();
            }

            if( $taken ) {
                $errors[] = $this->lang['group']['error'][8];
            }
        }

        $buttons = [];
        $script = null;
        $canDelete = $this->canDelete($group);

        if( $this->policy->canRestore($group) ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        if( $canDelete ) {
            $buttons[] = $group->deleted
                ? ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
                : ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red');
        }

        if( $this->policy->canEdit($group) ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $group->id), 'pencil');
            $script = cbShortcut('e', $this->url('edit', $group->id));
        }

        $unknown = ['date' => null, 'ugcId' => null];

        return $this->page('groupView.php', [
            'h1' => $group->name,
            'toptabs' => $this->tabs($group->deleted ? 'trash' : null, $group->id),
            'buttons' => $buttons,
            'script' => $script,
            'errors' => $errors,
            'access' => $this->app->access,
            'group' => $group,
            'parent' => $group->parentId === null ? null : $this->attempt('parent', fn() => $this->groups->find($group->parentId)),
            'role' => $group->roleId === null ? null : $this->attempt('role', fn() => $this->roles->find($group->roleId)),
            'history' => $this->attempt('history', fn() => $this->groups->history($group->id), ['created' => $unknown, 'changed' => $unknown]),
            'canDelete' => $canDelete
        ]);
    }



    // Neu und bearbeiten --------------------------------------------------------------------------

    private function create(
        Request $request
    ): Response
    {
        if( !$this->policy->canCreate() ) {
            return $this->redirect();
        }

        return $this->form($request, null);
    }

    private function edit(
        Request $request,
        Group $group
    ): Response
    {
        if( !$this->policy->canEdit($group) ) {
            return $this->redirect();
        }

        return $this->form($request, $group);
    }

    // Maske anzeigen oder speichern, $group null = neue Gruppe
    private function form(
        Request $request,
        ?Group $group
    ): Response
    {
        $this->app->touch();

        $action = $group ? 'edit' : 'new';

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, $action, $group?->id) ) {
                return $this->redirect();
            }

            $form = $this->service->save($group, $request->postArray('group'));

            // Gespeichert
            if( is_int($form) ) {
                return Response::redirect($this->url(null, $form));
            }
        }

        else
        {
            $form = $this->service->form($group);

            // Eine neue Gruppe beginnt im ersten Tab
            if( !$group ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        $back = $this->url(null, $group?->id);

        return $this->page('groupEdit.php', [
            'h1' => $group ? $group->name : $this->lang['headline']['groupNew'],
            'toptabs' => $this->tabs($group ? null : 'new', $group?->id),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $group?->id),
            'group' => $group,
            'form' => $form
        ]);
    }



    // Löschen -------------------------------------------------------------------------------------

    // In den Papierkorb verschieben oder daraus endgültig löschen
    private function delete(
        Request $request
    ): Response
    {
        $id = $request->postId();

        $group = $id !== null && $this->csrf->valid($request, $request->action, $id)
            ? $this->attempt('find', fn() => $this->groups->find($id))
            : null;

        if( !$group || !$this->canDelete($group) ) {
            return $this->redirect();
        }

        $this->app->touch();

        if( $request->action === 'delete' ) {
            $this->attempt('delete', fn() => $this->groups->moveToTrash($group->id));
            return $this->redirect();
        }

        $this->attempt('deleteFinal', fn() => $this->groups->deleteFromTrash($this->policy->canDelete(...), $group->id));
        return $this->redirect('trash');
    }

    // Papierkorb leeren
    private function clear(
        Request $request
    ): Response
    {
        if( $this->policy->canClearTrash() && $this->csrf->valid($request, 'clear') ) {
            $this->app->touch();
            $this->attempt('clear', fn() => $this->groups->deleteFromTrash($this->policy->canDelete(...)));
        }

        return $this->redirect();
    }

    // Sind die Untergruppen nicht lesbar, wird nicht gelöscht
    private function canDelete(
        Group $group
    ): bool
    {
        return $this->policy->canDelete($group, $this->attempt('children', fn() => $this->groups->hasChildren($group->id), true));
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->groups->hasTrash(), false);
    }

    // Zu einer Gruppe gibt es auch einen Reiter mit ihren Benutzern
    protected function tabs(
        ?string $active,
        ?int $id = null
    ): array
    {
        $tabs = parent::tabs($active, $id);

        if( $id !== null && $this->policy->canSeeUsers($id) && $this->attempt('users', fn() => $this->groups->hasUsers($id), false) ) {
            $tabs[] = $this->tab('users', C_BACKEND_URL .'user/?'. cbBuildQuery(['group' => $id]), false);
        }

        return $tabs;
    }
}
