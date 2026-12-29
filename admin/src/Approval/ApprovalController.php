<?php

namespace Cube\Approval;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;

/* EINSTELLUNGEN: Freigabe-Prozesse – Ablauf je Aktion */

final class ApprovalController extends AreaController
{
    protected const ZONE = 'settingsApproval';
    protected const AREA = 'approval';
    protected const SEARCHABLE = false;
    protected const RESETS = [
        'resetOverview' => [['overview'], null],
        'resetTrash'    => [['trash'], 'trash']
    ];

    private readonly ApprovalRepository $processes;
    private readonly ApprovalPolicy $policy;
    private readonly ApprovalService $service;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $this->processes = new ApprovalRepository($app->pdo, C_TABLEPREFIX, (int)( $app->permission['clientId'] ?? 0 ));
        $this->policy = new ApprovalPolicy($app->access);
        $this->service = new ApprovalService($this->processes, $app->access, $app->lang);
    }

    public function handle(
        Request $request
    ): Response
    {
        $action = $request->action;
        $known = [null, 'clear', 'delete', 'deleteFinal', 'edit', 'new', 'trash', ...array_keys(self::RESETS)];

        if( !$this->app->access->admin('approval', 'view') || !in_array($action, $known, true) ) {
            return $this->toDashboard();
        }

        // Ein bestimmter Prozess
        if( $request->id !== null )
        {
            $process = $this->attempt('find', fn() => $this->processes->find($request->id));

            if( !$process ) {
                return $this->toDashboard();
            }

            return $action === 'edit' ? $this->edit($request, $process) : $this->show($request, $process);
        }

        return match( $action ) {
            null, 'trash'           => $this->list($request),
            'new'                   => $this->create($request),
            'delete', 'deleteFinal' => $this->delete($request),
            'clear'                 => $this->clear($request),
            'edit'                  => $this->redirect(),
            default                 => $this->reset($action)
        };
    }



    // Übersicht und Papierkorb --------------------------------------------------------------------

    private function list(
        Request $request
    ): Response
    {
        $action = $request->action;

        // Ohne gelöschte Prozesse kein Papierkorb
        if( $action === 'trash' && !$this->hasTrash() ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($_SESSION, self::ZONE, $request->param, ['id', 'name']);

        if( $list->redirect !== null ) {
            return Response::redirect($this->url() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $items = $this->attempt('page', fn() => $this->processes->page($list), []);
        $hits = $this->attempt('count', fn() => $this->processes->count($list), 0);

        // Die Seite gibt es nicht (mehr): zur ersten Seite
        if( !$list->pageExists($hits) ) {
            $list->forgetPage();
            return $this->redirect($action);
        }

        $buttons = [];
        $script = null;

        if( $list->isChanged() ) {
            $buttons[] = $this->resetButton($list->view === 'trash' ? 'resetTrash' : 'resetOverview');
        }

        if( $list->view === 'overview' && $this->policy->canCreate() )
        {
            $buttons[] = $this->button('newApproval', 'blue', $this->url('new'), 'plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $list->view === 'trash' && $this->policy->canDelete() ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('approvalOverview.php', [
            'h1' => $this->lang['headline'][$list->view === 'trash' ? 'trash' : 'approval'],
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
        ApprovalProcess $process
    ): Response
    {
        $this->app->touch();

        $form = $this->service->view($process);
        $history = $this->attempt('history', fn() => $this->processes->history($process->id));

        // Nicht vollständig lesbar
        if( !$form || !$history ) {
            return $this->redirect();
        }

        $errors = [];

        if( $this->csrf->valid($request, 'recover', $process->id) && $this->policy->canRestore($process) )
        {
            // Gibt es inzwischen einen anderen Prozess mit dem Namen? (null = Abfrage fehlgeschlagen)
            $taken = $this->attempt('name', fn() => $this->processes->nameTaken($process->name, $process->id));

            if( $taken === false ) {
                $this->attempt('restore', fn() => $this->processes->restore($process->id, $this->app->access->ugcId()));
                return $this->redirect();
            }

            if( $taken ) {
                $errors[] = $this->lang['approval']['error'][3];
            }
        }

        // Löschen wurde gerade abgewiesen, weil der Prozess genutzt wird: einmaliger Hinweis
        if( isset($_SESSION[self::ZONE]['deleteBlocked']) )
        {
            if( $_SESSION[self::ZONE]['deleteBlocked'] === $process->id ) {
                $errors[] = $this->lang['approval']['error'][4];
            }
            unset($_SESSION[self::ZONE]['deleteBlocked']);
        }

        $usage = $this->usage($process->id);
        $canDelete = $this->policy->canDelete() && !$this->inUse($usage);
        $buttons = [];
        $script = null;

        if( $this->policy->canRestore($process) ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        if( $canDelete ) {
            $buttons[] = $process->deleted
                ? ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
                : ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red');
        }

        if( $this->policy->canEdit($process) ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $process->id), 'pencil');
            $script = cbShortcut('e', $this->url('edit', $process->id));
        }

        return $this->page('approvalView.php', [
            'h1' => $process->name,
            'toptabs' => $this->tabs($process->deleted ? 'trash' : null, $process->id),
            'buttons' => $buttons,
            'script' => $script,
            'errors' => $errors,
            'access' => $this->app->access,
            'process' => $process,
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
        ApprovalProcess $process
    ): Response
    {
        if( !$this->policy->canEdit($process) ) {
            return $this->redirect();
        }

        return $this->form($request, $process);
    }

    // Maske anzeigen oder speichern, $process null = neuer Prozess
    private function form(
        Request $request,
        ?ApprovalProcess $process
    ): Response
    {
        $this->app->touch();

        $action = $process ? 'edit' : 'new';

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, $action, $process?->id) ) {
                return $this->redirect();
            }

            $form = $this->service->save($process, $request->postArray('approval'));

            // Gespeichert
            if( is_int($form) ) {
                return Response::redirect($this->url(null, $form));
            }
        }

        else
        {
            $form = $this->service->form($process);

            // Nicht vollständig lesbar
            if( !$form ) {
                return $this->redirect();
            }

            // Ein neuer Prozess beginnt im ersten Tab
            if( !$process ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        $back = $this->url(null, $process?->id);

        return $this->page('approvalEdit.php', [
            'h1' => $process ? $process->name : $this->lang['headline']['approvalNew'],
            'toptabs' => $this->tabs($process ? null : 'new', $process?->id),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $process?->id),
            'process' => $process,
            'form' => $form,
            'openRequests' => $process ? $this->usage($process->id)['openRequests'] ?? 0 : 0
        ]);
    }



    // Löschen -------------------------------------------------------------------------------------

    // In den Papierkorb verschieben oder daraus endgültig löschen
    private function delete(
        Request $request
    ): Response
    {
        $id = $request->postId();

        $process = $id !== null && $this->policy->canDelete() && $this->csrf->valid($request, $request->action, $id)
            ? $this->attempt('find', fn() => $this->processes->find($id))
            : null;

        if( !$process ) {
            return $this->redirect();
        }

        // Genutzte Prozesse bleiben, siehe ApprovalRepository::usage().
        // Den Hinweis dazu zeigt show().
        if( $this->inUse($this->usage($process->id)) ) {
            $_SESSION[self::ZONE]['deleteBlocked'] = $process->id;
            return Response::redirect($this->url(null, $process->id));
        }

        $this->app->touch();

        if( $request->action === 'delete' ) {
            $this->attempt('delete', fn() => $this->processes->moveToTrash($process->id, $this->app->access->ugcId()));
            return $this->redirect();
        }

        $this->attempt('deleteFinal', fn() => $this->processes->deleteFromTrash($process->id));
        return $this->redirect('trash');
    }

    // Papierkorb leeren. Genutzte Prozesse bleiben darin.
    private function clear(
        Request $request
    ): Response
    {
        if( $this->policy->canDelete() && $this->csrf->valid($request, 'clear') ) {
            $this->app->touch();
            $this->attempt('clear', fn() => $this->processes->deleteFromTrash());
        }

        return $this->redirect();
    }

    // Wer nutzt den Prozess? null = nicht feststellbar
    private function usage(
        int $id
    ): ?array
    {
        return $this->attempt('usage', fn() => $this->processes->usage($id));
    }

    // Im Zweifel gilt ein Prozess als genutzt
    private function inUse(
        ?array $usage
    ): bool
    {
        return $usage === null || array_filter($usage);
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->processes->hasTrash(), false);
    }
}
