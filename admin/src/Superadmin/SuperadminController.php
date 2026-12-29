<?php

namespace Cube\Superadmin;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;
use Cube\User\AccountRepository;
use Cube\User\User;
use Cube\User\UserAccounts;

/* Superadmins – Ablauf je Aktion */

final class SuperadminController extends AreaController
{
    protected const ZONE = 'settingsSuperadmin';
    protected const AREA = 'superadmin';
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetSearch'   => [['search', 'searchResult'], 'search'],
        'resetTrash'    => [['trash'], 'trash']
    ];

    private readonly SuperadminRepository $superadmins;
    private readonly UserAccounts $accounts;
    private readonly SuperadminPolicy $policy;
    private readonly SuperadminService $service;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $repository = new AccountRepository($app->pdo, C_TABLEPREFIX);

        $this->superadmins = new SuperadminRepository($app->pdo, C_TABLEPREFIX, $repository);
        $this->accounts = new UserAccounts($app->pdo, $app->permission);
        $this->policy = new SuperadminPolicy($app->access);
        $this->service = new SuperadminService($this->superadmins, $repository, $this->accounts, $app->access, $app->lang, self::notify(...));
    }

    public function handle(
        Request $request
    ): Response
    {
        $action = $request->action;
        $known = [null, 'clear', 'delete', 'deleteFinal', 'edit', 'new', 'search', 'searchResult', 'trash', ...array_keys(self::RESETS)];

        if( !$this->policy->canEnter() || !in_array($action, $known, true) ) {
            return $this->toDashboard();
        }

        // Ein bestimmter Superadmin
        if( $request->id !== null )
        {
            $user = $this->attempt('find', fn() => $this->superadmins->find($request->id));

            if( !$user ) {
                return $this->toDashboard();
            }

            return match( $action ) {
                null    => $this->show($request, $user),
                'edit'  => $this->edit($request, $user),
                default => $this->redirect(null, $user->id)
            };
        }

        return match( $action ) {
            null, 'searchResult', 'trash' => $this->list($request),
            'new'                         => $this->form($request, null),
            'search'                      => $this->search($request, 'superadminSearch.php'),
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

        // Ohne Suche keine Ergebnisse, ohne gelöschte Superadmins kein Papierkorb
        if( ( $action === 'searchResult' && !$this->searchFields() ) || ( $action === 'trash' && !$this->hasTrash() ) ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($_SESSION, self::ZONE, $request->param, SuperadminRepository::sortFields());

        if( $list->redirect !== null ) {
            return Response::redirect($this->url() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        ['items' => $items, 'total' => $hits] = $this->attempt('overview',
            fn() => $this->superadmins->page($list, $list->view === 'searchResult' ? $this->searchFields() : [], $this->lang),
            ['items' => [], 'total' => 0]
        );

        // Die Seite gibt es nicht (mehr)
        if( $hits > 0 && !$list->pageExists($hits) ) {
            $list->forgetPage();
            return $this->redirect($action);
        }

        $buttons = [];
        $script = null;

        // Bei Suchergebnissen löscht der Knopf auch die Suche
        if( $list->isChanged() || $list->view === 'searchResult' ) {
            $buttons[] = $this->resetButton(['overview' => 'resetOverview', 'searchResult' => 'resetSearch', 'trash' => 'resetTrash'][$list->view]);
        }

        if( $list->view === 'overview' )
        {
            $buttons[] = $this->button('newSuperadmin', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $list->view === 'trash' ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('superadminOverview.php', [
            'h1' => $this->lang['headline'][[
                'overview' => 'superadmins',
                'searchResult' => $hits === 1 ? 'searchResult' : 'searchResults',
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
                'id' => ['name' => $this->lang['table']['id'], 'class' => 'id'],
                'name' => ['name' => $this->lang['table']['name'], 'class' => 'main-cell', 'link' => true, 'sortable' => true],
                'email' => ['name' => $this->lang['table']['email'], 'sortable' => true],
                'status' => ['name' => $this->lang['table']['status'], 'sortable' => true],
                'changed' => ['name' => $this->lang['table']['changed'], 'type' => 'date'],
                'changedBy' => ['name' => $this->lang['table']['changedBy']],
                'created' => ['name' => $this->lang['table']['created'], 'type' => 'date'],
                'createdBy' => ['name' => $this->lang['table']['createdBy']]
            ]
        ]);
    }

    // Eine neue Suche beginnt auch mit der Standard-Sortierung
    protected function forgetResults(): void
    {
        ListState::reset($_SESSION, self::ZONE, 'searchResult');
    }



    // Lesen, wiederherstellen, einladen, Zwei-Faktor zurücksetzen ---------------------------------

    private function show(
        Request $request,
        User $user
    ): Response
    {
        $this->app->touch();

        $errors = [];
        $canEdit = $this->policy->canEdit($user);
        $canInvite = $this->policy->canInvite($user);
        $canRestore = $this->policy->canRestore($user);
        $canResetTwoFactor = $canEdit && $this->accounts->canResetTwoFactor($user->accountId);

        // Die Knöpfe schicken Formulare an diese Seite. Danach neu laden, damit ein Aktualisieren nichts wiederholt.
        $pressed = fn(string $action, bool $allowed) => $allowed && $request->post($action) !== null && $this->csrf->valid($request, $action, $user->id);

        if( $pressed('recover', $canRestore) )
        {
            $error = $this->restore($user);

            if( $error === null ) {
                return $this->redirect();
            }

            $errors[] = $this->lang['user']['error'][$error];
        }

        if( $pressed('invite', $canInvite) ) {
            $this->service->invite($user->id, $user->accountId, $user->email);
            return $this->redirect(null, $user->id);
        }

        if( $pressed('twoFactorReset', $canResetTwoFactor) )
        {
            $done = $this->accounts->resetTwoFactor($user->accountId);
            self::notify($user->id, $done, $done ? $this->lang['twoFactor']['reset']['done'] : $this->lang['user']['error'][25]);

            return $this->redirect(null, $user->id);
        }

        $unknown = ['date' => null, 'ugcId' => null];

        return $this->page('superadminView.php', [
            'h1' => $user->name($this->lang),
            'toptabs' => $this->tabs($user->deleted ? 'trash' : 'view'),
            'buttons' => $this->viewButtons($user, $canResetTwoFactor),
            'script' => $canEdit ? cbShortcut('e', $this->url('edit', $user->id)) : null,
            'errors' => $errors,
            'notices' => self::takeNotices($user->id),
            'user' => $user,
            'languages' => $this->accounts->languages(),
            'history' => $this->attempt('history', fn() => $this->superadmins->history($user->id), ['created' => $unknown, 'changed' => $unknown]),
            'canDelete' => $this->policy->canDelete($user),
            'canInvite' => $canInvite,
            'canResetTwoFactor' => $canResetTwoFactor,
            'canRestore' => $canRestore
        ]);
    }

    private function viewButtons(
        User $user,
        bool $canResetTwoFactor
    ): array
    {
        $buttons = [];

        if( $canResetTwoFactor ) {
            $buttons[] = ['name' => cbHtml($this->lang['twoFactor']['reset']['button']), 'dataModal' => 'lightboxTwoFactor', 'ghost' => true, 'color' => 'white', 'url' => 'javascript:;'];
        }

        if( $this->policy->canRestore($user) ) {
            $buttons[] = ['dataSubmit' => 'formRecover'] + $this->button('recover', 'white');
        }

        if( $this->policy->canDelete($user) ) {
            $buttons[] = $user->deleted
                ? ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
                : ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red');
        }

        if( $this->policy->canInvite($user) ) {
            $buttons[] = ['name' => cbHtml($this->lang['user']['inviteResend']), 'dataSubmit' => 'formInvite', 'ghost' => true, 'color' => 'white', 'url' => 'javascript:;'];
        }

        if( $this->policy->canEdit($user) ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $user->id), 'pencil');
        }

        return $buttons;
    }

    // Rückgabe: Nummer der Meldung in $lang['user']['error'], null = wiederhergestellt
    private function restore(
        User $user
    ): ?int
    {
        // Lässt sich die Adresse nicht prüfen, wird nicht wiederhergestellt
        if( $this->attempt('email', fn() => $this->superadmins->hasEmailConflict($user), true) ) {
            return 22;
        }

        return $this->attempt('restore', fn() => $this->superadmins->restore($user, $this->app->access->ugcId()), false) ? null : 26;
    }



    // Neu und bearbeiten --------------------------------------------------------------------------

    private function edit(
        Request $request,
        User $user
    ): Response
    {
        return $this->policy->canEdit($user) ? $this->form($request, $user) : $this->toDashboard();
    }

    // Maske anzeigen oder speichern, $user null = neuer Superadmin
    private function form(
        Request $request,
        ?User $user
    ): Response
    {
        $this->app->touch();

        $action = $user ? 'edit' : 'new';
        $post = $request->postArray('superadmin');

        if( !$request->isSubmitted() )
        {
            $form = $this->service->form($user);

            // Ein neuer Superadmin beginnt im ersten Tab
            if( !$user ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        elseif( !$this->csrf->valid($request, $action, $user?->id) ) {
            $form = $this->service->expired($user, $post);
        }

        else
        {
            $form = $this->service->save($user, $post);

            // Gespeichert
            if( is_int($form) ) {
                return $this->redirect(null, $form);
            }
        }

        $back = $this->url(null, $user?->id);

        return $this->page('superadminEdit.php', [
            'h1' => $user ? $user->name($this->lang) : $this->lang['headline']['superadminNew'],
            'toptabs' => $this->tabs($action),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $user?->id),
            'user' => $user,
            'form' => $form
        ]);
    }



    // Löschen -------------------------------------------------------------------------------------

    // In den Papierkorb verschieben oder daraus endgültig löschen, die ID steht im Formular
    private function delete(
        Request $request
    ): Response
    {
        $id = $request->postId();
        $user = $id === null ? null : $this->attempt('find', fn() => $this->superadmins->find($id));

        if( !$user || !$this->policy->canDelete($user) || !$this->csrf->valid($request, $request->action, $id) ) {
            return $this->redirect();
        }

        $this->app->touch();

        if( $request->action === 'delete' ) {
            $this->attempt('delete', fn() => $this->superadmins->moveToTrash($id, $this->app->access->ugcId()));
            return $this->redirect();
        }

        $this->attempt('delete', fn() => $this->superadmins->deleteFinal($id));
        return $this->redirect('trash');
    }

    // Papierkorb leeren
    private function clear(
        Request $request
    ): Response
    {
        if( $this->csrf->valid($request, 'clear') ) {
            $this->app->touch();
            $this->attempt('clear', fn() => $this->superadmins->deleteFinal());
        }

        return $this->redirect();
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->superadmins->hasTrash(), false);
    }
}
