<?php

namespace Cube\Client;

use Cube\App;
use Cube\Cache\CacheCleaner;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;
use Cube\User\AccountRepository;

/* Mandanten – Ablauf je Aktion */

final class ClientController extends AreaController
{
    protected const ZONE = 'settingsClient';
    protected const AREA = 'client';
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetSearch'   => [['search', 'searchResult'], 'search'],
        'resetTrash'    => [['trash'], 'trash']
    ];

    private readonly ClientRepository $clients;
    private readonly ClientPolicy $policy;
    private readonly ClientService $service;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $this->clients = new ClientRepository($app->pdo, C_TABLEPREFIX, new AccountRepository($app->pdo, C_TABLEPREFIX));
        $this->policy = new ClientPolicy($app->access);
        $this->service = new ClientService($this->clients, new ClientFiles([C_MEDIA_PATH, C_CACHE_PATH, C_TEMPLATE_PATH, C_RULE_PATH]), $app->access, $app->lang, fn(int $clientId) => ( new CacheCleaner($app->pdo, C_TABLEPREFIX, C_CACHE_PATH, $clientId) )->all());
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

        // Ein bestimmter Mandant
        if( $request->id !== null )
        {
            $client = $this->attempt('find', fn() => $this->clients->find($request->id));

            if( !$client ) {
                return $this->toDashboard();
            }

            return match( $action ) {
                null    => $this->show($request, $client),
                'edit'  => $this->edit($request, $client),
                default => $this->redirect(null, $client->id)
            };
        }

        return match( $action ) {
            null, 'searchResult', 'trash' => $this->list($request),
            'new'                         => $this->form($request, null),
            'search'                      => $this->search($request, 'clientSearch.php'),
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

        // Ohne Suche keine Ergebnisse, ohne gelöschte Mandanten kein Papierkorb
        if( ( $action === 'searchResult' && !$this->searchFields() ) || ( $action === 'trash' && !$this->hasTrash() ) ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($_SESSION, self::ZONE, $request->param, ClientRepository::sortFields());

        if( $list->redirect !== null ) {
            return Response::redirect($this->url() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        ['items' => $items, 'total' => $hits] = $this->attempt('overview',
            fn() => $this->clients->page($list, $list->view === 'searchResult' ? $this->searchFields() : [], $this->lang),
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
            $buttons[] = $this->button('newClient', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $list->view === 'trash' ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('clientOverview.php', [
            'h1' => $this->lang['headline'][[
                'overview' => 'clients',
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
                'status' => ['name' => $this->lang['table']['status'], 'sortable' => true, 'filterable' => true],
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



    // Lesen und wiederherstellen ------------------------------------------------------------------

    private function show(
        Request $request,
        Client $client
    ): Response
    {
        $this->app->touch();

        $errors = [];

        if( $this->policy->canRestore($client) && $this->csrf->valid($request, 'recover', $client->id) )
        {
            $error = $this->restore($client);

            if( $error === null ) {
                return $this->redirect();
            }

            $errors[] = $this->lang['client']['error'][$error];
        }

        $canEdit = $this->policy->canEdit($client);
        $unknown = ['date' => null, 'ugcId' => null];

        return $this->page('clientView.php', [
            'h1' => $client->name,
            'toptabs' => $this->tabs($client->deleted ? 'trash' : 'view'),
            'buttons' => $client->deleted ? [
                ['dataSubmit' => 'formRecover'] + $this->button('recover', 'white'),
                ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
            ] : [
                ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red'),
                $this->button('edit', 'blue', $this->url('edit', $client->id), 'pencil')
            ],
            'script' => $canEdit ? cbShortcut('e', $this->url('edit', $client->id)) : null,
            'errors' => $errors,
            'client' => $client,
            'history' => $this->attempt('history', fn() => $this->clients->history($client->id), ['created' => $unknown, 'changed' => $unknown])
        ]);
    }

    // Rückgabe: Nummer der Meldung in $lang['client']['error'], null = wiederhergestellt
    private function restore(
        Client $client
    ): ?int
    {
        return $this->attempt('restore', function() use ( $client ): ?int
        {
            if( (string)$client->domain !== '' && $this->clients->domainTaken($client->domain, $client->id) ) {
                return 9;
            }

            $this->clients->restore($client->id, $this->app->access->ugcId());
            return null;
        }, 10);
    }



    // Neu und bearbeiten --------------------------------------------------------------------------

    private function edit(
        Request $request,
        Client $client
    ): Response
    {
        return $this->policy->canEdit($client) ? $this->form($request, $client) : $this->redirect();
    }

    // Maske anzeigen oder speichern, $client null = neuer Mandant
    private function form(
        Request $request,
        ?Client $client
    ): Response
    {
        $this->app->touch();

        $action = $client ? 'edit' : 'new';

        if( !$request->isSubmitted() )
        {
            $form = $this->service->form($client);

            // Ein neuer Mandant beginnt im ersten Tab
            if( !$client ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        elseif( !$this->csrf->valid($request, $action, $client?->id) ) {
            return $this->redirect();
        }

        else
        {
            $form = $this->service->save($client, $request->postArray('client'));

            // Gespeichert
            if( is_int($form) ) {
                return $this->redirect(null, $form);
            }
        }

        $back = $this->url(null, $client?->id);

        return $this->page('clientEdit.php', [
            'h1' => $client ? $client->name : $this->lang['headline']['clientNew'],
            'toptabs' => $this->tabs($action),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $client?->id),
            'client' => $client,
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
        $client = $id === null ? null : $this->attempt('find', fn() => $this->clients->find($id));

        if( !$client || !$this->csrf->valid($request, $request->action, $id) ) {
            return $this->redirect();
        }

        $this->app->touch();

        if( $request->action === 'delete' ) {
            $this->attempt('delete', fn() => $this->clients->moveToTrash($id, $this->app->access->ugcId()));
            return $this->redirect();
        }

        $this->attempt('delete', fn() => $this->service->deleteFinal($id));
        return $this->redirect('trash');
    }

    // Papierkorb leeren
    private function clear(
        Request $request
    ): Response
    {
        if( $this->csrf->valid($request, 'clear') ) {
            $this->app->touch();
            $this->attempt('clear', fn() => $this->service->deleteFinal());
        }

        return $this->redirect();
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->clients->hasTrash(), false);
    }
}
