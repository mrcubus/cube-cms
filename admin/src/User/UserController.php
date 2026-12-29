<?php

namespace Cube\User;

use Cube\App;
use Cube\GlobalSearch\AreaSearchPage;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;

/* Benutzer – Ablauf je Aktion */

// Links stehen die Gruppen des Mandanten. Zu einem Aufruf gehört die Gruppe aus der Adresse (?group=) oder die des
// gewählten Benutzers (?id=). Sortierung und Suche merkt sich jede Gruppe für sich: $_SESSION['user'][Gruppe].
final class UserController extends AreaController
{
    protected const ZONE = 'user';
    protected const AREA = 'user';
    protected const ENTRY_TAB = 'user';
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetSearch'   => [['search', 'searchResult'], 'search'],
        'resetTrash'    => [['trash'], 'trash']
    ];

    private const ACTIONS = ['clear', 'columns', 'delete', 'deleteFinal', 'edit', 'invite', 'new', 'recover', 'search', 'searchGlobal', 'searchGlobalReset', 'searchResult', 'trash', 'twoFactorReset'];

    private readonly UserRepository $users;
    private readonly UserAccounts $accounts;
    private readonly UserPolicy $policy;
    private readonly UserService $service;
    private readonly UserOverview $overview;

    // Sichtbare Gruppen als Baum und die gewählte Gruppe, null = keine
    private array $tree = [];
    private ?UserGroup $group = null;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $clientId = (int)( $app->permission['clientId'] ?? 0 );

        $accounts = new AccountRepository($app->pdo, C_TABLEPREFIX);

        $this->users = new UserRepository($app->pdo, C_TABLEPREFIX, $clientId, $accounts);
        $this->accounts = new UserAccounts($app->pdo, $app->permission);
        $this->policy = new UserPolicy($app->access);
        $this->service = new UserService($this->users, $accounts, $this->accounts, $app->access, $app->lang, self::notify(...));
        $this->overview = new UserOverview($app->pdo, C_TABLEPREFIX, $clientId);
    }

    public function handle(
        Request $request
    ): Response
    {
        $action = $request->action;
        $known = [null, ...self::ACTIONS, ...array_keys(self::RESETS)];

        // Superadmins brauchen einen gewählten Mandanten
        if( empty($this->app->permission['clientId']) || !$this->policy->canEnter() || !in_array($action, $known, true) ) {
            return $this->toDashboard();
        }

        $groupId = (int)( $request->param['group'] ?? 0 ) ?: null;
        $user = null;

        // Ein bestimmter Benutzer
        if( $groupId === null && $request->id )
        {
            $user = $this->attempt('find', fn() => $this->users->find($request->id));

            if( !$user ) {
                return $this->toDashboard();
            }

            $groupId = $user->groupId;
        }

        $this->tree = $this->groupTree($groupId);

        if( $groupId === null ) {
            return $this->withoutGroup($request);
        }

        // Ausgeblendete Gruppen und die ohne Recht stehen nicht im Baum
        if( !isset($this->groups()[$groupId]) ) {
            return $this->toDashboard();
        }

        $this->group = $this->attempt('group', fn() => $this->users->findGroup($groupId));

        if( !$this->group ) {
            return $this->toStart();
        }

        if( $user ) {
            return match( $action ) {
                'edit'                  => $this->edit($request, $user),
                'delete', 'deleteFinal' => $this->delete($request, $user),
                'invite'                => $this->invite($request, $user),
                'twoFactorReset'        => $this->resetTwoFactor($request, $user),
                default                 => $this->show($request, $user)
            };
        }

        return match( $action ) {
            null, 'searchResult', 'trash'                  => $this->list($request),
            'new'                                          => $this->create($request),
            'columns'                                      => $this->saveColumns($request),
            'search'                                       => $this->search($request, 'userSearch.php', containerId: $groupId),
            'clear'                                        => $this->clear($request),
            'resetOverview', 'resetSearch', 'resetTrash'   => $this->reset($action),
            default                                        => $this->toStart()
        };
    }

    // Startseite des Bereichs und die Suche über alle Gruppen
    private function withoutGroup(
        Request $request
    ): Response
    {
        if( $request->action === null ) {
            return $this->page('userDashboard.php', []);
        }

        return in_array($request->action, ['searchGlobal', 'searchGlobalReset'], true) ? $this->searchGlobal($request) : $this->toStart();
    }



    // Übersicht, Suchergebnisse, Papierkorb -------------------------------------------------------

    private function list(
        Request $request
    ): Response
    {
        $action = $request->action;

        if( $action === 'searchResult' && !$this->searchFields() ) {
            return $this->toStart();
        }

        if( $action === 'trash' && !$this->hasTrash() ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($this->store(), $this->storeKey(), $request->param, UserOverview::sortFields(),
            $this->group->sort ?? 'name',
            $this->group->order ?? 'asc',
            $this->group->itemsPerPage ?? 25
        );

        if( $list->redirect !== null ) {
            return Response::redirect($this->baseUrl() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $filter = in_array($request->param['filter'] ?? null, UserOverview::FILTERS, true) ? $request->param['filter'] : null;

        ['items' => $items, 'total' => $hits] = $this->attempt('overview',
            fn() => $this->overview->page($this->group->id, $list, $filter, $list->view === 'searchResult' ? $this->searchFields() : [], $this->lang),
            ['items' => [], 'total' => 0]
        );

        // Die Seite gibt es nicht (mehr)
        if( $hits > 0 && !$list->pageExists($hits) ) {
            $list->forgetPage();
            return Response::redirect($this->baseUrl() .'?'. cbBuildQuery(array_filter(['action' => $action, 'filter' => $filter, 'group' => $this->group->id])));
        }

        $buttons = [];
        $script = null;
        $canClear = $list->view === 'trash' && $this->policy->canClearTrash($this->group->id);

        // Bei Suchergebnissen löscht der Knopf auch die Suche
        if( $list->isChanged() || $list->view === 'searchResult' ) {
            $buttons[] = $this->resetButton(['overview' => 'resetOverview', 'searchResult' => 'resetSearch', 'trash' => 'resetTrash'][$list->view]);
        }

        if( $list->view === 'overview' && $this->policy->canCreate($this->group->id) )
        {
            $buttons[] = $this->button('newUser', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $canClear ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('userOverview.php', [
            'h1' => match( $list->view ) {
                'overview'     => $this->group->name,
                'searchResult' => $this->lang['headline'][$hits > 1 ? 'searchResults' : 'searchResult'],
                'trash'        => $this->lang['headline']['trash']
            },
            'toptabs' => $this->tabs($action),
            'buttons' => $buttons,
            'script' => $script,
            'group' => $this->group,
            'list' => $list,
            'filter' => $filter,
            'items' => $items,
            'hits' => $hits,
            'pagination' => $hits > $list->itemsPerPage
                ? cbPagination($this->lang, $request->param, $list->urlSort, $list->urlOrder, $hits, $list->page, $list->itemsPerPage, $this->baseUrl())
                : null,
            'columns' => UserColumns::create($this->lang, ...$this->attempt('columns', fn() => $this->users->columns($this->group->id, $this->app->access->ugcId()), [null, null])),
            'canSetColumnDefault' => $this->policy->canEditGroup(),
            'canClear' => $canClear
        ]);
    }

    // Eine neue Suche beginnt auch mit der Standard-Sortierung
    protected function forgetResults(): void
    {
        ListState::reset($this->store(), $this->storeKey(), 'searchResult');
    }

    // Spalten der Übersicht speichern
    private function saveColumns(
        Request $request
    ): Response
    {
        // Zurück in die Ansicht, aus der gespeichert wurde
        $view = $request->post('returnAction');
        $back = $this->redirect(in_array($view, ['searchResult', 'trash'], true) ? $view : null);

        if( !$request->isSubmitted() || !$this->csrf->valid($request, 'columns', $this->group->id, false) ) {
            return $back;
        }

        $this->app->touch();

        $scope = $request->post('scope');
        $columns = UserColumns::filter($request->post('columns'), UserColumns::available($this->lang));
        $ugcId = $this->app->access->ugcId();

        // Auswahl des Benutzers speichern oder zurücksetzen
        if( $scope === 'reset' || ( $scope === 'user' && $columns ) ) {
            $this->attempt('columns', fn() => $this->users->saveOwnColumns($this->group->id, $ugcId, $scope === 'reset' ? [] : $columns));
        }

        elseif( $this->policy->canEditGroup() )
        {
            // Standard der Gruppe speichern, danach gilt er auch für den Benutzer selbst
            if( $scope === 'container' && $columns ) {
                $this->attempt('columns', fn() => $this->users->transaction(function() use ( $ugcId, $columns ): void {
                    $this->users->saveOwnColumns($this->group->id, $ugcId, []);
                    $this->users->saveGroupColumns($this->group->id, $columns);
                }));
            }

            elseif( $scope === 'containerReset' ) {
                $this->attempt('columns', fn() => $this->users->saveGroupColumns($this->group->id, []));
            }
        }

        return $back;
    }



    // Lesen und wiederherstellen ------------------------------------------------------------------

    private function show(
        Request $request,
        User $user
    ): Response
    {
        $this->app->touch();

        $errors = [];
        $canRestore = $this->policy->canRestore($user);

        if( $canRestore && $this->csrf->valid($request, 'recover', $user->id) )
        {
            $restored = $this->attempt('restore', function() use ( $user ): bool {
                $this->users->restore($user, $this->app->access->ugcId());
                return true;
            }, false);

            if( $restored ) {
                return $this->redirect();
            }

            $errors[] = $this->lang['user']['error'][25];
        }

        $isOwn = $this->policy->isOwn($user);
        $canDelete = $this->policy->canDelete($user);
        $canEdit = $this->policy->canEdit($user) && !$isOwn;
        $canInvite = $this->policy->canInvite($user);
        $canResetTwoFactor = $canEdit && $this->accounts->canResetTwoFactor($user->accountId);

        $buttons = [];

        if( $canResetTwoFactor ) {
            $buttons[] = ['name' => cbHtml($this->lang['twoFactor']['reset']['button']), 'dataModal' => 'lightboxTwoFactor', 'ghost' => true, 'color' => 'white', 'url' => 'javascript:;'];
        }

        if( $canRestore ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        if( $canDelete ) {
            $buttons[] = $user->deleted
                ? ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
                : ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red');
        }

        if( $canInvite ) {
            $buttons[] = ['name' => cbHtml($this->lang['user']['inviteResend']), 'dataSubmit' => 'formInvite', 'ghost' => true, 'color' => 'white', 'url' => 'javascript:;'];
        }

        if( $canEdit ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $user->id), 'pencil');
        }

        $unknown = ['date' => null, 'ugcId' => null];
        $viewerId = $this->app->access->isSuperadmin() ? null : $this->app->access->userId();

        return $this->page('userView.php', [
            'h1' => $user->name($this->lang),
            'toptabs' => $user->deleted ? $this->tabs('trash') : $this->tabs(null, $user->id),
            'buttons' => $buttons,
            'script' => $canEdit ? cbShortcut('e', $this->url('edit', $user->id)) : null,
            'errors' => $errors,
            'notices' => self::takeNotices($user->id),
            'user' => $user,
            'languages' => $this->accounts->languages(),
            'clients' => $this->attempt('clients', fn() => $this->users->clients($user->accountId, $viewerId), []),
            'history' => $this->attempt('history', fn() => $this->users->history($user->id), ['created' => $unknown, 'changed' => $unknown]),
            'canDelete' => $canDelete,
            'canInvite' => $canInvite,
            'canResetTwoFactor' => $canResetTwoFactor,
            'canRestore' => $canRestore
        ]);
    }

    // Einladung erneut verschicken, solange sie nicht angenommen ist
    private function invite(
        Request $request,
        User $user
    ): Response
    {
        if( $this->policy->canInvite($user) && $request->isSubmitted() && $this->csrf->valid($request, 'invite', $user->id) ) {
            $this->app->touch();
            $this->service->invite($user->id, $user->accountId, $user->email);
        }

        return $this->redirect(null, $user->id);
    }

    // Zwei-Faktor-Anmeldung zurücksetzen, z.B. wenn das Handy verloren ist
    private function resetTwoFactor(
        Request $request,
        User $user
    ): Response
    {
        if( $this->policy->canEdit($user) && $request->post('twoFactorReset') !== null
            && $this->csrf->valid($request, 'twoFactorReset', $user->id) && $this->accounts->canResetTwoFactor($user->accountId) )
        {
            $this->app->touch();

            $done = $this->accounts->resetTwoFactor($user->accountId);
            self::notify($user->id, $done, $done ? $this->lang['twoFactor']['reset']['done'] : $this->lang['user']['error'][25]);
        }

        return $this->redirect(null, $user->id);
    }



    // Neu und bearbeiten --------------------------------------------------------------------------

    private function create(
        Request $request
    ): Response
    {
        return $this->policy->canCreate($this->group->id) ? $this->form($request, null) : $this->toStart();
    }

    private function edit(
        Request $request,
        User $user
    ): Response
    {
        return $this->policy->canEdit($user) ? $this->form($request, $user) : $this->toStart();
    }

    // Maske anzeigen oder speichern, $user null = neuer Benutzer
    private function form(
        Request $request,
        ?User $user
    ): Response
    {
        $this->app->touch();

        $action = $user ? 'edit' : 'new';
        $post = $request->postArray('user');

        if( !$request->isSubmitted() )
        {
            $form = $this->service->form($user, $this->groups());

            // Ein neuer Benutzer beginnt im ersten Tab
            if( !$user ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        // Ein neuer Benutzer hat noch keine ID, der Hash gilt dort für die Gruppe
        elseif( !$this->csrf->valid($request, $action, $user->id ?? $this->group->id, $user !== null) ) {
            $form = $this->service->expired($user, $this->groups(), $post);
        }

        else
        {
            $form = $this->service->save($user, $this->group->id, $this->groups(), $post);

            // Gespeichert
            if( is_int($form) ) {
                return $this->redirect(null, $form);
            }
        }

        $back = $this->url(null, $user?->id);

        return $this->page('userEdit.php', [
            'h1' => $user ? $user->name($this->lang) : $this->lang['headline']['userNew'],
            'toptabs' => $this->tabs($user ? null : 'new', $user?->id),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $user?->id),
            'group' => $this->group,
            'user' => $user,
            'form' => $form
        ]);
    }



    // Löschen -------------------------------------------------------------------------------------

    // In den Papierkorb verschieben oder daraus endgültig löschen. Ohne Papierkorb in der Gruppe sofort endgültig.
    private function delete(
        Request $request,
        User $user
    ): Response
    {
        $final = $request->action === 'deleteFinal';

        if( $final !== $user->deleted || !$this->policy->canDelete($user) || !$this->csrf->valid($request, $request->action, $user->id) ) {
            return $this->toStart();
        }

        $this->app->touch();

        if( $final || !$this->group->trashEnabled ) {
            $this->attempt('delete', fn() => $this->users->delete($user->id));
        } else {
            $this->attempt('delete', fn() => $this->users->moveToTrash($user->id, $this->app->access->ugcId()));
        }

        return $this->redirect($final && $this->group->trashEnabled ? 'trash' : null);
    }

    // Papierkorb der Gruppe leeren
    private function clear(
        Request $request
    ): Response
    {
        if( !$this->policy->canClearTrash($this->group->id) || !$this->csrf->valid($request, 'clear', $this->group->id) ) {
            return $this->toStart();
        }

        $this->app->touch();
        $this->attempt('clear', fn() => $this->users->clearTrash($this->group->id, $this->policy->isManager()));

        return $this->redirect();
    }



    // Gruppen und Bausteine der Seiten ------------------------------------------------------------

    // Sichtbare Gruppen als Baum für die Navigation
    private function groupTree(
        ?int $activeId
    ): array
    {
        include_once C_BACKEND_PATH .'function/function.cbBuildNestedParentArray.php';

        $groups = [];

        foreach( $this->attempt('groups', fn() => $this->users->groups($this->policy->visibleGroups()), []) as $row ) {
            $groups[] = $row + [
                'active' => (int)$row['id'] === $activeId,
                'icon' => cbRenderSvg(C_BACKEND_PATH .'img/icon/users.svg'),
                'url' => $this->baseUrl() .'?'. cbBuildQuery(['group' => $row['id']])
            ];
        }

        $tree = cbBuildNestedParentArray($groups, $this->lang);
        cbSortNestedParentArray($tree, 'title', 'asc');

        return $tree;
    }

    // Alle Gruppen des Baums untereinander: [ID => ['title' => ..., 'depth' => ...]]
    private function groups(): array
    {
        return cbBuildFlatParentArray($this->tree);
    }

    protected function navigation(): array
    {
        $searching = $this->group === null && ( $this->app->param['action'] ?? null ) === 'searchGlobal';

        return [
            'navMain' => self::ZONE,
            'navSub' => [
                'headline' => $this->lang['navMain']['groups'],
                'items' => AreaSearchPage::navigation($this->app, self::ZONE, $this->baseUrl(), $this->tree, $searching)
            ]
        ];
    }

    // Dazu ein Reiter zum Bearbeiten der Gruppe
    protected function tabs(
        ?string $active,
        ?int $id = null
    ): array
    {
        $tabs = parent::tabs($active, $id);

        if( $this->policy->canEditGroup() ) {
            $tabs[] = $this->tab('editGroup', C_BACKEND_URL .'group/?'. cbBuildQuery(['id' => $this->group->id]), false);
        }

        return $tabs;
    }

    // Ohne Benutzer gehört zu jeder Adresse die Gruppe
    protected function url(
        ?string $action = null,
        ?int $id = null
    ): string
    {
        return $this->baseUrl() .'?'. cbBuildQuery(array_filter([
            'action' => $action,
            'id' => $id,
            'group' => $id === null ? $this->group->id : null
        ], fn($value) => $value !== null));
    }

    // Startseite des Bereichs ohne Gruppe
    private function toStart(): Response
    {
        return Response::redirect($this->baseUrl());
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->users->hasTrash($this->group->id), false);
    }

    protected function &store(): array
    {
        $_SESSION[self::ZONE] ??= [];

        return $_SESSION[self::ZONE];
    }

    protected function storeKey(): string
    {
        return (string)$this->group->id;
    }
}
