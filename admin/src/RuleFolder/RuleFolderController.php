<?php

namespace Cube\RuleFolder;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;

/* EINSTELLUNGEN: Ordner für Regeln – Ablauf je Aktion */

final class RuleFolderController extends AreaController
{
    protected const ZONE = 'settingsRule';
    protected const AREA = 'rule';
    protected const RESETS = [
        'resetOverview'     => [['overview'], null],
        'resetSearch'       => [['search', 'searchResult'], 'search'],
        'resetSearchResult' => [['searchResult'], 'searchResult'],
        'resetTrash'        => [['trash'], 'trash']
    ];

    private readonly RuleFolderRepository $folders;
    private readonly RuleFolderPolicy $policy;
    private readonly RuleFolderService $service;
    private readonly RuleFolderOverview $overview;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $clientId = (int)( $app->permission['clientId'] ?? 0 );

        $this->folders = new RuleFolderRepository($app->pdo, C_TABLEPREFIX, $clientId);
        $this->policy = new RuleFolderPolicy($app->access);
        $this->service = new RuleFolderService($this->folders, $app->access, $app->lang);
        $this->overview = new RuleFolderOverview($app->pdo, C_TABLEPREFIX, $clientId);
    }

    public function handle(
        Request $request
    ): Response
    {
        $action = $request->action;
        $known = [null, 'clear', 'delete', 'deleteFinal', 'edit', 'new', 'search', 'searchResult', 'trash', ...array_keys(self::RESETS)];

        if( !$this->policy->canView() || !in_array($action, $known, true) ) {
            return $this->toDashboard();
        }

        // Ein bestimmter Ordner
        if( $request->id !== null )
        {
            $folder = $this->attempt('find', fn() => $this->folders->find($request->id));

            if( !$folder ) {
                return $this->toDashboard();
            }

            return match( $action ) {
                null    => $this->show($request, $folder),
                'edit'  => $this->edit($request, $folder),
                default => $this->redirect()
            };
        }

        return match( $action ) {
            null, 'searchResult', 'trash' => $this->list($request),
            'new'                         => $this->create($request),
            'search'                      => $this->search($request, 'ruleFolderSearch.php'),
            'delete', 'deleteFinal'       => $this->delete($request),
            'clear'                       => $this->clear($request),
            'edit'                        => $this->redirect(),
            default                       => $this->reset($action)
        };
    }

    // Die Adresse heißt anders als der Bereich, weil "rule/" die Regeln selbst zeigt
    protected function baseUrl(): string
    {
        return C_BACKEND_URL . self::ZONE .'/';
    }



    // Übersicht, Suchergebnisse, Papierkorb -------------------------------------------------------

    private function list(
        Request $request
    ): Response
    {
        $action = $request->action;

        // Ohne Suche keine Ergebnisse, ohne gelöschte Ordner kein Papierkorb
        if( ( $action === 'searchResult' && !$this->searchFields() ) || ( $action === 'trash' && !$this->hasTrash() ) ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($_SESSION, self::ZONE, $request->param, RuleFolderOverview::SORT_FIELDS);

        if( $list->redirect !== null ) {
            return Response::redirect($this->url() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $filter = in_array($request->param['filter'] ?? null, RuleFolderOverview::FILTERS, true) ? $request->param['filter'] : null;

        ['items' => $items, 'total' => $hits] = $this->attempt('overview', fn() => $list->view === 'overview' && $filter === null
            ? $this->overview->tree($list, self::openFolders())
            : $this->overview->flat($list, $filter, $list->view === 'searchResult' ? $this->searchFields() : []),
        ['items' => [], 'total' => 0]);

        // Die Seite gibt es nicht (mehr)
        if( $hits > 0 && !$list->pageExists($hits) ) {
            $list->forgetPage();
            return $this->redirect($action);
        }

        $buttons = [];
        $script = null;
        $canClear = $list->view === 'trash' && $this->policy->canDelete();

        if( $list->isChanged() ) {
            $buttons[] = $this->resetButton(['overview' => 'resetOverview', 'searchResult' => 'resetSearchResult', 'trash' => 'resetTrash'][$list->view]);
        }

        if( $list->view === 'overview' && $this->policy->canCreate() )
        {
            $buttons[] = $this->button('newRuleContainer', 'blue', $this->url('new'), 'folder-plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $canClear ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('ruleFolderOverview.php', [
            'h1' => $this->lang['headline'][[
                'overview' => 'ruleContainers',
                'searchResult' => $hits > 1 ? 'searchResults' : 'searchResult',
                'trash' => 'trash'
            ][$list->view]],
            'toptabs' => $this->tabs($action),
            'buttons' => $buttons,
            'script' => $script,
            'errors' => array_column(self::takeNotices(self::ZONE), 'text'),
            'list' => $list,
            'filter' => $filter,
            'items' => $items,
            'hits' => $hits,
            'pagination' => $hits > $list->itemsPerPage
                ? cbPagination($this->lang, $request->param, $list->urlSort, $list->urlOrder, $hits, $list->page, $list->itemsPerPage, $this->url())
                : null,
            'table' => RuleFolderOverview::columns($this->lang),
            'canClear' => $canClear
        ]);
    }

    // Unterordner für das Aufklappen in der Übersicht (Ajax\TreePart), null = kein Zugriff
    public function toggle(
        int $id
    ): ?array
    {
        if( !$this->policy->canView() ) {
            return null;
        }

        $_SESSION[self::ZONE]['overviewTree'][$id] = 1;

        return $this->attempt('toggle', fn() => $this->overview->branch($id, self::openFolders()), []);
    }

    // Aufgeklappte Ordner: [ID => 1]
    private static function openFolders(): array
    {
        $open = $_SESSION[self::ZONE]['overviewTree'] ?? null;

        return is_array($open) ? $open : [];
    }



    // Lesen und wiederherstellen ------------------------------------------------------------------

    private function show(
        Request $request,
        RuleFolder $folder
    ): Response
    {
        $this->app->touch();

        $errors = array_column(self::takeNotices(self::noticeKey($folder->id)), 'text');
        $parent = $folder->parentId === null ? null : $this->attempt('parent', fn() => $this->folders->find($folder->parentId));

        // Wiederherstellen geht nur, solange der Eltern-Ordner nicht selbst im Papierkorb liegt
        $parentActive = $folder->parentId === null || ( $parent && !$parent->deleted );

        if( $this->csrf->valid($request, 'recover', $folder->id) && $this->policy->canRestore($folder) )
        {
            $error = $parentActive ? $this->restore($folder) : 4;

            if( $error === null ) {
                return $this->redirect(null, $folder->id);
            }

            $errors[] = $this->lang['ruleContainer']['error'][$error];
        }

        $buttons = [];
        $script = null;
        $canRestore = $this->policy->canRestore($folder) && $parentActive;
        $canDelete = $this->policy->canDelete();

        if( $canRestore ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        // Lässt sich der Ordner gerade nicht löschen, sagt das Fenster, warum
        if( $canDelete ) {
            $buttons[] = $folder->deleted
                ? ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
                : ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red');
        }

        if( $this->policy->canEdit($folder) ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $folder->id), 'pencil');
            $script = cbShortcut('e', $this->url('edit', $folder->id));
        }

        $unknown = ['date' => null, 'ugcId' => null];

        return $this->page('ruleFolderView.php', [
            'h1' => $folder->name,
            'toptabs' => $this->tabs($folder->deleted ? 'trash' : null, $folder->id),
            'buttons' => $buttons,
            'script' => $script,
            'errors' => $errors,
            'access' => $this->app->access,
            'folder' => $folder,
            'parent' => $parent,
            'history' => $this->attempt('history', fn() => $this->folders->history($folder->id), ['created' => $unknown, 'changed' => $unknown]),
            'canRestore' => $canRestore,
            'canDelete' => $canDelete,
            'obstacle' => $canDelete ? $this->obstacle($folder) : null
        ]);
    }

    // Rückgabe: null = wiederhergestellt, sonst Nummer der Meldung
    private function restore(
        RuleFolder $folder
    ): ?int
    {
        // null = Abfrage fehlgeschlagen
        $taken = $this->attempt('name', fn() => $this->folders->nameTaken($folder->name, $folder->id));

        if( $taken ) {
            return 3;
        }

        return $taken === false && $this->attempt('restore', function() use ( $folder ): bool {
            $this->folders->restore($folder->id, $this->app->access->ugcId());
            return true;
        }, false) ? null : 10;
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
        RuleFolder $folder
    ): Response
    {
        if( !$this->policy->canEdit($folder) ) {
            return $this->redirect(null, $folder->id);
        }

        return $this->form($request, $folder);
    }

    // Maske anzeigen oder speichern, $folder null = neuer Ordner
    private function form(
        Request $request,
        ?RuleFolder $folder
    ): Response
    {
        $this->app->touch();

        $action = $folder ? 'edit' : 'new';
        $back = $this->url(null, $folder?->id);

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, $action, $folder?->id) ) {
                return Response::redirect($back);
            }

            $form = $this->service->save($folder, $request->postArray('ruleContainer'));

            // Gespeichert
            if( is_int($form) ) {
                return $this->redirect(null, $form);
            }
        }

        else
        {
            $form = $this->service->form($folder);

            // Ein neuer Ordner beginnt im ersten Tab
            if( !$folder ) {
                $_SESSION[self::ZONE]['tab'] = 1;
            }
        }

        return $this->page('ruleFolderEdit.php', [
            'h1' => $folder ? $folder->name : $this->lang['headline']['ruleContainerNew'],
            'toptabs' => $this->tabs($folder ? null : 'new', $folder?->id),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $folder?->id),
            'folder' => $folder,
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

        $folder = $id !== null && $this->policy->canDelete() && $this->csrf->valid($request, $request->action, $id)
            ? $this->attempt('find', fn() => $this->folders->find($id))
            : null;

        if( !$folder ) {
            return $this->redirect();
        }

        // Endgültig löschen nur aus dem Papierkorb. Sonst steht der Grund auf der Seite des Ordners.
        if( $folder->deleted !== ( $request->action === 'deleteFinal' ) || $this->obstacle($folder) !== null ) {
            return $this->redirect(null, $id);
        }

        $this->app->touch();

        // null = Abfrage fehlgeschlagen
        $done = $this->attempt('delete', function() use ( $folder ): bool
        {
            if( !$folder->deleted ) {
                return $this->folders->moveToTrash($folder->id, $this->app->access->ugcId());
            }

            $this->folders->deleteFromTrash($folder->id);
            return true;
        });

        if( $done === null ) {
            self::notify(self::noticeKey($id), false, $this->lang['ruleContainer']['error'][8]);
        }

        if( !$done ) {
            return $this->redirect(null, $id);
        }

        return $this->redirect($folder->deleted ? 'trash' : null);
    }

    // Papierkorb leeren
    private function clear(
        Request $request
    ): Response
    {
        if( !$this->policy->canDelete() || !$this->csrf->valid($request, 'clear') ) {
            return $this->redirect();
        }

        $this->app->touch();

        $done = $this->attempt('clear', function(): bool {
            $this->folders->deleteFromTrash();
            return true;
        }, false);

        if( !$done ) {
            self::notify(self::ZONE, false, $this->lang['ruleContainer']['error'][9]);
        }

        return $this->redirect($done ? null : 'trash');
    }

    // Warum lässt sich der Ordner gerade nicht löschen? null = nichts spricht dagegen
    private function obstacle(
        RuleFolder $folder
    ): ?string
    {
        $text = $this->lang['ruleContainer']['error'];

        // Endgültig löschen: Auch Unterordner im Papierkorb gingen sonst verloren
        if( $this->attempt('children', fn() => $this->folders->hasChildren($folder->id, $folder->deleted), true) ) {
            return $text[$folder->deleted ? 6 : 5];
        }

        if( $folder->deleted ) {
            return null;
        }

        $assigned = $this->attempt('assigned', fn() => $this->folders->assignedTo($folder->id));

        // Nicht lesbar: nicht löschen
        if( $assigned === null ) {
            return $text[8];
        }

        $names = array_map(fn(array $container) => $container['name'] . ( $container['deleted'] == 1 ? ' ('. $this->lang['headline']['trash'] .')' : '' ), $assigned);

        return $names ? sprintf($text[11], implode(', ', $names)) : null;
    }

    // Hinweise stehen für alle Bereiche zusammen in der Session, deshalb mit dem Namen des Bereichs
    private static function noticeKey(
        int $id
    ): string
    {
        return self::ZONE . $id;
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->folders->hasTrash(), false);
    }
}
