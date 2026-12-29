<?php

namespace Cube\Role;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;

/* EINSTELLUNGEN: Rollen – Ablauf je Aktion */

final class RoleController extends AreaController
{
    protected const ZONE = 'settingsRole';
    protected const AREA = 'role';
    protected const RESETS = [
        'resetOverview'     => [['overview'], null],
        'resetSearch'       => [['search', 'searchResult'], 'search'],
        'resetSearchResult' => [['searchResult'], 'searchResult'],
        'resetTrash'        => [['trash'], 'trash']
    ];

    private readonly RoleRepository $roles;
    private readonly RolePolicy $policy;
    private readonly RoleService $service;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $this->roles = new RoleRepository($app->pdo, C_TABLEPREFIX, (int)( $app->permission['clientId'] ?? 0 ));
        $this->policy = new RolePolicy($app->access);
        $this->service = new RoleService($this->roles, $app->access, $app->lang);
    }

    public function handle(
        Request $request
    ): Response
    {
        $action = $request->action;
        $known = [null, 'clear', 'delete', 'deleteFinal', 'edit', 'new', 'search', 'searchResult', 'trash', ...array_keys(self::RESETS)];

        if( !$this->app->access->admin('role', 'view') || !in_array($action, $known, true) ) {
            return $this->toDashboard();
        }

        // Eine bestimmte Rolle
        if( $request->id !== null )
        {
            $role = $this->attempt('find', fn() => $this->roles->find($request->id));

            if( !$role ) {
                return $this->toDashboard();
            }

            return $action === 'edit' ? $this->edit($request, $role) : $this->show($request, $role);
        }

        return match( $action ) {
            null, 'searchResult', 'trash' => $this->list($request),
            'new'                         => $this->create($request),
            'search'                      => $this->search($request, 'roleSearch.php'),
            'delete', 'deleteFinal'       => $this->delete($request),
            'clear'                       => $this->clear($request),
            'edit'                        => $this->redirect(),
            default                       => $this->reset($action)
        };
    }



    // Übersicht, Suchergebnisse, Papierkorb -------------------------------------------------------

    private function list(
        Request $request
    ): Response
    {
        $action = $request->action;
        $fields = $this->searchFields();

        // Ohne Suche keine Ergebnisse, ohne gelöschte Rollen kein Papierkorb
        if( ( $action === 'searchResult' && !$fields ) || ( $action === 'trash' && !$this->hasTrash() ) ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($_SESSION, self::ZONE, $request->param, ['id', 'name']);

        if( $list->redirect !== null ) {
            return Response::redirect($this->url() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $search = $action === 'searchResult' ? $fields : [];
        $items = $this->attempt('page', fn() => $this->roles->page($list, $search), []);
        $hits = $this->attempt('count', fn() => $this->roles->count($list, $search), 0);

        // Die Seite gibt es nicht (mehr): zur ersten Seite
        if( !$list->pageExists($hits) ) {
            $list->forgetPage();
            return $this->redirect($action);
        }

        $buttons = [];
        $script = null;

        if( $list->isChanged() ) {
            $buttons[] = $this->resetButton(['overview' => 'resetOverview', 'searchResult' => 'resetSearchResult', 'trash' => 'resetTrash'][$list->view]);
        }

        if( $list->view === 'overview' && $this->policy->canCreate() )
        {
            $buttons[] = $this->button('newRole', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $list->view === 'trash' && $this->app->access->admin('role', 'delete') ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('roleOverview.php', [
            'h1' => $this->lang['headline'][[
                'overview' => 'role',
                'searchResult' => $hits > 1 ? 'searchResults' : 'searchResult',
                'trash' => 'trash'
            ][$list->view]],
            'toptabs' => $this->tabs($action),
            'buttons' => $buttons,
            'script' => $script,
            'list' => $list,
            'items' => $items,
            'hits' => $hits,
            'pagination' => $hits > $list->itemsPerPage
                ? cbPagination($this->lang, $request->param, $list->urlSort, $list->urlOrder, $hits, $list->page, $list->itemsPerPage, $this->url())
                : null,
            'table' => [
                'id' => ['name' => $this->lang['table']['id'], 'secondary' => true],
                'name' => ['class' => 'main-cell', 'link' => true, 'name' => $this->lang['table']['name'], 'sortable' => true]
            ]
        ]);
    }



    // Lesen und wiederherstellen ------------------------------------------------------------------

    private function show(
        Request $request,
        Role $role
    ): Response
    {
        $this->app->touch();

        $form = $this->service->form($role);
        $history = $this->attempt('history', fn() => $this->roles->history($role->id));

        // Nicht vollständig lesbar
        if( !$form || !$history ) {
            return $this->redirect();
        }

        $errors = [];

        if( $this->csrf->valid($request, 'recover', $role->id) && $this->policy->canRestore($role) )
        {
            // Gibt es inzwischen eine andere Rolle mit dem Namen? (null = Abfrage fehlgeschlagen)
            $taken = $this->attempt('name', fn() => $this->roles->nameTaken($role->name, $role->id));

            if( $taken === false ) {
                $this->attempt('restore', fn() => $this->roles->restore($role->id, $this->app->access->ugcId()));
                return $this->redirect();
            }

            if( $taken ) {
                $errors[] = $this->lang['role']['error'][4];
            }
        }

        $buttons = [];
        $script = null;
        $canDelete = $this->policy->canDelete($role);

        if( $this->policy->canRestore($role) ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        if( $canDelete ) {
            $buttons[] = $role->deleted
                ? ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
                : ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red');
        }

        if( $this->policy->canEdit($role) ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $role->id), 'pencil');
            $script = cbShortcut('e', $this->url('edit', $role->id));
        }

        return $this->page('roleView.php', [
            'h1' => $role->name,
            'toptabs' => $this->tabs($role->deleted ? 'trash' : null, $role->id),
            'buttons' => $buttons,
            'script' => $script,
            'errors' => $errors,
            'access' => $this->app->access,
            'role' => $role,
            'form' => $form,
            'history' => $history,
            'groups' => $role->deleted ? [] : cbSortAlphabet($this->attempt('groups', fn() => $this->roles->groups($role->id), [])),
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
        Role $role
    ): Response
    {
        if( !$this->policy->canEdit($role) ) {
            return $this->redirect();
        }

        return $this->form($request, $role);
    }

    // Maske anzeigen oder speichern, $role null = neue Rolle
    private function form(
        Request $request,
        ?Role $role
    ): Response
    {
        $this->app->touch();

        $action = $role ? 'edit' : 'new';

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, $action, $role?->id) ) {
                return $this->redirect();
            }

            $form = $this->service->save($role, $request->postArray('role'));

            // Gespeichert
            if( is_int($form) ) {
                return Response::redirect($this->url() .'?'. cbBuildQuery(['id' => $form]));
            }
        }

        else
        {
            $form = $this->service->form($role);

            // Nicht vollständig lesbar
            if( !$form ) {
                return $this->redirect();
            }

            // Eine neue Rolle beginnt im ersten Tab
            if( !$role ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        $back = $this->url(null, $role?->id);

        return $this->page('roleEdit.php', [
            'h1' => $role ? $role->name : $this->lang['headline']['roleNew'],
            'toptabs' => $this->tabs($role ? null : 'new', $role?->id),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $role?->id),
            'role' => $role,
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

        $role = $id !== null && $this->csrf->valid($request, $request->action, $id)
            ? $this->attempt('find', fn() => $this->roles->find($id))
            : null;

        if( !$role || !$this->policy->canDelete($role) ) {
            return $this->redirect();
        }

        $this->app->touch();

        if( $request->action === 'delete' ) {
            $this->attempt('delete', fn() => $this->roles->moveToTrash($role->id, $this->app->access->ugcId()));
            return $this->redirect();
        }

        $this->attempt('deleteFinal', fn() => $this->roles->deleteFromTrash($this->policy->canDelete(...), $role->id));
        return $this->redirect('trash');
    }

    // Papierkorb leeren. Benutzer löschen dabei nur, was sie auch einzeln löschen dürften.
    private function clear(
        Request $request
    ): Response
    {
        if( $this->app->access->admin('role', 'delete') && $this->csrf->valid($request, 'clear') ) {
            $this->app->touch();
            $this->attempt('clear', fn() => $this->roles->deleteFromTrash($this->policy->canDelete(...)));
        }

        return $this->redirect();
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->roles->hasTrash(), false);
    }
}
