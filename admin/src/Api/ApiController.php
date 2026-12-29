<?php

namespace Cube\Api;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;

/* API-Zugänge – Ablauf je Aktion */

final class ApiController extends AreaController
{
    protected const ZONE = 'settingsApi';
    protected const AREA = 'api';
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetSearch'   => [['search', 'searchResult'], 'search'],
        'resetTrash'    => [['trash'], 'trash']
    ];

    private readonly ApiRepository $apis;
    private readonly ApiPolicy $policy;
    private readonly ApiService $service;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $this->apis = new ApiRepository($app->pdo, C_TABLEPREFIX, (int)$app->permission['clientId']);
        $this->policy = new ApiPolicy($app->access);
        $this->service = new ApiService($this->apis, $app->access, $app->lang, C_SSL_PATH);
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

        // Ein bestimmter Zugang
        if( $request->id !== null )
        {
            $api = $this->attempt('find', fn() => $this->apis->find($request->id));

            if( !$api ) {
                return $this->toDashboard();
            }

            return match( $action ) {
                null    => $this->show($request, $api),
                'edit'  => $this->edit($request, $api),
                default => $this->redirect(null, $api->id)
            };
        }

        return match( $action ) {
            null, 'searchResult', 'trash' => $this->list($request),
            'new'                         => $this->form($request, null),
            'search'                      => $this->search($request, 'apiSearch.php'),
            'delete', 'deleteFinal'       => $this->delete($request),
            'clear'                       => $this->clear($request),
            'edit'                        => $this->redirect(),
            default                       => $this->reset($action)
        };
    }

    // Der Bereich heißt bei den Einstellungen "api", in der Adresse aber "apis"
    protected function baseUrl(): string
    {
        return C_BACKEND_URL .'apis/';
    }



    // Übersicht, Suchergebnisse, Papierkorb -------------------------------------------------------

    private function list(
        Request $request
    ): Response
    {
        $action = $request->action;

        // Ohne Suche keine Ergebnisse, ohne gelöschte Zugänge kein Papierkorb
        if( ( $action === 'searchResult' && !$this->searchFields() ) || ( $action === 'trash' && !$this->hasTrash() ) ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($_SESSION, self::ZONE, $request->param, ApiRepository::SORT_FIELDS);

        if( $list->redirect !== null ) {
            return Response::redirect($this->url() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $filter = in_array($request->param['filter'] ?? null, ['active', 'inactive'], true) ? $request->param['filter'] : null;

        ['items' => $items, 'total' => $hits] = $this->attempt('overview',
            fn() => $this->apis->page($list, $filter, $list->view === 'searchResult' ? $this->searchFields() : []),
            ['items' => [], 'total' => 0]
        );

        // Die Seite gibt es nicht (mehr), z.B. nach dem Einschalten des Filters: zur ersten Seite
        if( !$list->pageExists($hits) ) {
            $list->forgetPage();
            $query = array_filter(['action' => $action, 'filter' => $filter]);
            return Response::redirect($this->url() . ( $query ? '?'. cbBuildQuery($query) : '' ));
        }

        $buttons = [];
        $script = null;

        // Bei Suchergebnissen löscht der Knopf auch die Suche
        if( $list->isChanged() || $list->view === 'searchResult' ) {
            $buttons[] = $this->resetButton(['overview' => 'resetOverview', 'searchResult' => 'resetSearch', 'trash' => 'resetTrash'][$list->view]);
        }

        if( $list->view === 'overview' )
        {
            $buttons[] = $this->button('newApi', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $list->view === 'trash' ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('apiOverview.php', [
            'h1' => $this->lang['headline'][[
                'overview' => 'api',
                'searchResult' => $hits === 1 ? 'searchResult' : 'searchResults',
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
            'table' => [
                'id' => ['name' => $this->lang['table']['id'], 'secondary' => true],
                'name' => ['class' => 'main-cell', 'link' => true, 'name' => $this->lang['table']['name'], 'sortable' => true],
                'status' => ['name' => $this->lang['table']['status'], 'sortable' => true]
            ]
        ]);
    }



    // Lesen und wiederherstellen ------------------------------------------------------------------

    private function show(
        Request $request,
        Api $api
    ): Response
    {
        $this->app->touch();

        $errors = [];

        if( $this->policy->canRestore($api) && $this->csrf->valid($request, 'recover', $api->id) )
        {
            $errors = $this->restore($api);

            if( !$errors ) {
                return $this->redirect();
            }
        }

        // Ein neuer Zugang zeigt einmalig seinen Private Key, dafür den Tab "Einstellungen" öffnen
        $privateKey = PendingKey::of($api->id);

        if( $privateKey !== null ) {
            $_SESSION[self::ZONE]['tab'] = 2;
        }

        $canEdit = $this->policy->canEdit($api);
        $unknown = ['date' => null, 'ugcId' => null];

        return $this->page('apiView.php', [
            'h1' => $api->name,
            'toptabs' => $api->deleted ? $this->tabs('trash') : $this->tabs(null, $api->id),
            'buttons' => $api->deleted ? [
                ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white'),
                ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
            ] : [
                ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red'),
                $this->button('edit', 'blue', $this->url('edit', $api->id), 'pencil')
            ],
            'script' => $canEdit ? cbShortcut('e', $this->url('edit', $api->id)) : null,
            'errors' => $errors,
            'access' => $this->app->access,
            'api' => $api,
            'groups' => $this->attempt('groups', fn() => $this->apis->groupTree($this->lang), []),
            'groupIds' => $this->attempt('groupIds', fn() => $this->apis->groupIds($api->id), []),
            'history' => $this->attempt('history', fn() => $this->apis->history($api->id), ['created' => $unknown, 'changed' => $unknown]),
            'privateKey' => $privateKey
        ]);
    }

    // Rückgabe: Meldungen, leer = wiederhergestellt
    private function restore(
        Api $api
    ): array
    {
        $text = $this->lang['api']['error'];

        return $this->attempt('restore', function() use ( $api, $text ): array
        {
            $errors = [
                ...( $this->apis->taken('name', $api->name, $api->id) ? [$text[3]] : [] ),
                ...( $this->apis->taken('issuer', $api->issuer, $api->id) ? [$text[4]] : [] )
            ];

            if( !$errors ) {
                $this->apis->restore($api->id, $this->app->access->ugcId());
            }

            return $errors;
        }, [$text[13]]);
    }



    // Neu und bearbeiten --------------------------------------------------------------------------

    private function edit(
        Request $request,
        Api $api
    ): Response
    {
        return $this->policy->canEdit($api) ? $this->form($request, $api) : $this->redirect();
    }

    // Maske anzeigen oder speichern, $api null = neuer Zugang
    private function form(
        Request $request,
        ?Api $api
    ): Response
    {
        $this->app->touch();

        $action = $api ? 'edit' : 'new';

        if( !$request->isSubmitted() )
        {
            $form = $this->attempt('form', fn() => $this->service->form($api));

            // Ohne die Gruppen keine Maske, sonst gingen die Zuordnungen beim Speichern verloren
            if( !$form ) {
                return $this->redirect();
            }

            // Ein neuer Zugang beginnt im ersten Tab
            if( !$api ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        elseif( !$this->csrf->valid($request, $action, $api?->id) ) {
            return $this->redirect();
        }

        else
        {
            $form = $this->service->save($api, $request->postArray('api'));

            // Gespeichert
            if( is_int($form) ) {
                return $this->redirect(null, $form);
            }
        }

        $back = $this->url(null, $api?->id);

        return $this->page('apiEdit.php', [
            'h1' => $api ? $api->name : $this->lang['headline']['apiNew'],
            'toptabs' => $api ? $this->tabs(null, $api->id) : $this->tabs('new'),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $api?->id),
            'api' => $api,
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

        if( $id === null || !$this->csrf->valid($request, $request->action, $id) ) {
            return $this->redirect();
        }

        $this->app->touch();

        if( $request->action === 'delete' ) {
            $this->attempt('delete', fn() => $this->apis->moveToTrash($id, $this->app->access->ugcId()));
            return $this->redirect();
        }

        $this->attempt('delete', fn() => $this->apis->deleteFromTrash($id));
        return $this->redirect('trash');
    }

    // Papierkorb leeren
    private function clear(
        Request $request
    ): Response
    {
        if( $this->csrf->valid($request, 'clear') ) {
            $this->app->touch();
            $this->attempt('clear', fn() => $this->apis->deleteFromTrash());
        }

        return $this->redirect();
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->apis->hasTrash(), false);
    }
}
