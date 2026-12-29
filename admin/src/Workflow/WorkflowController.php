<?php

namespace Cube\Workflow;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;

/* EINSTELLUNGEN: Workflows – Ablauf je Aktion */

final class WorkflowController extends AreaController
{
    protected const ZONE = 'settingsWorkflow';
    protected const AREA = 'workflow';
    protected const RESETS = [
        'resetOverview'     => [['overview'], null],
        'resetSearch'       => [['search', 'searchResult'], 'search'],
        'resetSearchResult' => [['searchResult'], 'searchResult'],
        'resetTrash'        => [['trash'], 'trash']
    ];

    private readonly WorkflowRepository $workflows;
    private readonly WorkflowPolicy $policy;
    private readonly WorkflowService $service;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $this->workflows = new WorkflowRepository($app->pdo, C_TABLEPREFIX, (int)( $app->permission['clientId'] ?? 0 ));
        $this->policy = new WorkflowPolicy($app->access);
        $this->service = new WorkflowService($this->workflows, $app->access, $app->lang);
    }

    public function handle(
        Request $request
    ): Response
    {
        $action = $request->action;
        $known = [null, 'clear', 'delete', 'deleteFinal', 'edit', 'new', 'search', 'searchResult', 'trash', ...array_keys(self::RESETS)];

        if( !$this->app->access->admin('workflow', 'view') || !in_array($action, $known, true) ) {
            return $this->toDashboard();
        }

        // Ein bestimmter Workflow
        if( $request->id !== null )
        {
            $workflow = $this->attempt('find', fn() => $this->workflows->find($request->id));

            if( !$workflow ) {
                return $this->toDashboard();
            }

            return $action === 'edit' ? $this->edit($request, $workflow) : $this->show($request, $workflow);
        }

        return match( $action ) {
            null, 'searchResult', 'trash' => $this->list($request),
            'new'                         => $this->create($request),
            'search'                      => $this->search($request, 'workflowSearch.php'),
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

        // Ohne Suche keine Ergebnisse, ohne gelöschte Workflows kein Papierkorb
        if( ( $action === 'searchResult' && !$fields ) || ( $action === 'trash' && !$this->hasTrash() ) ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($_SESSION, self::ZONE, $request->param, ['id', 'name']);

        if( $list->redirect !== null ) {
            return Response::redirect($this->url() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $search = $action === 'searchResult' ? $fields : [];
        $items = $this->attempt('page', fn() => $this->workflows->page($list, $search), []);
        $hits = $this->attempt('count', fn() => $this->workflows->count($list, $search), 0);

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
            $buttons[] = $this->button('newWorkflow', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $list->view === 'trash' && $this->policy->canDelete() ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('workflowOverview.php', [
            'h1' => $this->lang['headline'][[
                'overview' => 'workflow',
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
        Workflow $workflow
    ): Response
    {
        $this->app->touch();

        $form = $this->service->form($workflow);
        $history = $this->attempt('history', fn() => $this->workflows->history($workflow->id));

        // Nicht vollständig lesbar
        if( !$form || !$history ) {
            return $this->redirect();
        }

        $errors = [];

        if( $this->csrf->valid($request, 'recover', $workflow->id) && $this->policy->canRestore($workflow) )
        {
            // Gibt es inzwischen einen anderen Workflow mit dem Namen? (null = Abfrage fehlgeschlagen)
            $taken = $this->attempt('name', fn() => $this->workflows->nameTaken($workflow->name, $workflow->id));

            if( $taken === false ) {
                $this->attempt('restore', fn() => $this->workflows->restore($workflow->id, $this->app->access->ugcId()));
                return $this->redirect();
            }

            if( $taken ) {
                $errors[] = $this->lang['workflow']['error'][3];
            }
        }

        // Löschen wurde gerade abgewiesen, weil der Workflow genutzt wird: einmaliger Hinweis
        if( isset($_SESSION[self::ZONE]['deleteBlocked']) )
        {
            if( $_SESSION[self::ZONE]['deleteBlocked'] === $workflow->id ) {
                $errors[] = $this->lang['workflow']['error'][4];
            }
            unset($_SESSION[self::ZONE]['deleteBlocked']);
        }

        $usage = $this->usage($workflow->id);
        $canDelete = $this->policy->canDelete() && !$this->inUse($usage);
        $buttons = [];
        $script = null;

        if( $this->policy->canRestore($workflow) ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        if( $canDelete ) {
            $buttons[] = $workflow->deleted
                ? ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
                : ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red');
        }

        if( $this->policy->canEdit($workflow) ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $workflow->id), 'pencil');
            $script = cbShortcut('e', $this->url('edit', $workflow->id));
        }

        return $this->page('workflowView.php', [
            'h1' => $workflow->name,
            'toptabs' => $this->tabs($workflow->deleted ? 'trash' : null, $workflow->id),
            'buttons' => $buttons,
            'script' => $script,
            'errors' => $errors,
            'access' => $this->app->access,
            'workflow' => $workflow,
            'form' => $form,
            'history' => $history,
            'usage' => array_filter($usage ?? []),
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
        Workflow $workflow
    ): Response
    {
        if( !$this->policy->canEdit($workflow) ) {
            return $this->redirect();
        }

        return $this->form($request, $workflow);
    }

    // Maske anzeigen oder speichern, $workflow null = neuer Workflow
    private function form(
        Request $request,
        ?Workflow $workflow
    ): Response
    {
        $this->app->touch();

        $action = $workflow ? 'edit' : 'new';

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, $action, $workflow?->id) ) {
                return $this->redirect();
            }

            $form = $this->service->save($workflow, $request->postArray('workflow'));

            // Gespeichert
            if( is_int($form) ) {
                return Response::redirect($this->url(null, $form));
            }
        }

        else
        {
            $form = $this->service->form($workflow);

            // Nicht vollständig lesbar
            if( !$form ) {
                return $this->redirect();
            }

            // Ein neuer Workflow beginnt im ersten Tab
            if( !$workflow ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        $back = $this->url(null, $workflow?->id);

        return $this->page('workflowEdit.php', [
            'h1' => $workflow ? $workflow->name : $this->lang['headline']['workflowNew'],
            'toptabs' => $this->tabs($workflow ? null : 'new', $workflow?->id),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $workflow?->id),
            'access' => $this->app->access,
            'workflow' => $workflow,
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

        $workflow = $id !== null && $this->policy->canDelete() && $this->csrf->valid($request, $request->action, $id)
            ? $this->attempt('find', fn() => $this->workflows->find($id))
            : null;

        if( !$workflow ) {
            return $this->redirect();
        }

        // Genutzte Workflows bleiben, sonst wären die Beiträge der Container nicht mehr bearbeitbar.
        // Den Hinweis dazu zeigt show().
        if( $this->inUse($this->usage($workflow->id)) ) {
            $_SESSION[self::ZONE]['deleteBlocked'] = $workflow->id;
            return Response::redirect($this->url(null, $workflow->id));
        }

        $this->app->touch();

        if( $request->action === 'delete' ) {
            $this->attempt('delete', fn() => $this->workflows->moveToTrash($workflow->id, $this->app->access->ugcId()));
            return $this->redirect();
        }

        $this->attempt('deleteFinal', fn() => $this->workflows->deleteFromTrash($workflow->id));
        return $this->redirect('trash');
    }

    // Papierkorb leeren. Genutzte Workflows bleiben darin.
    private function clear(
        Request $request
    ): Response
    {
        if( $this->policy->canDelete() && $this->csrf->valid($request, 'clear') ) {
            $this->app->touch();
            $this->attempt('clear', fn() => $this->workflows->deleteFromTrash());
        }

        return $this->redirect();
    }

    // Wer nutzt den Workflow? null = nicht feststellbar
    private function usage(
        int $id
    ): ?array
    {
        return $this->attempt('usage', fn() => $this->workflows->usage($id));
    }

    // Im Zweifel gilt ein Workflow als genutzt
    private function inUse(
        ?array $usage
    ): bool
    {
        return $usage === null || array_filter($usage);
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->workflows->hasTrash(), false);
    }
}
