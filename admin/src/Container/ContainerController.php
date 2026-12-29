<?php

namespace Cube\Container;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Overview\ListState;

/* EINSTELLUNGEN: Beitragsarten und Medien-Ordner – Ablauf je Aktion */

// Beide unterscheiden sich nur in Adresse, Rechten und Texten, siehe ContentContainerController und MediaContainerController.
abstract class ContainerController extends AreaController
{
    protected const TYPE = ContainerType::Content;
    protected const RESETS = [
        'resetOverview'     => [['overview'], null],
        'resetSearch'       => [['search', 'searchResult'], 'search'],
        'resetSearchResult' => [['searchResult'], 'searchResult'],
        'resetTrash'        => [['trash'], 'trash']
    ];

    private readonly ContainerRepository $containers;
    private readonly ContainerPolicy $policy;
    private readonly ContainerService $service;
    private readonly ContainerOverview $overview;
    private readonly array $text;  # Texte dieser Art

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $clientId = (int)( $app->permission['clientId'] ?? 0 );

        $this->containers = new ContainerRepository($app->pdo, C_TABLEPREFIX, $clientId, static::TYPE);
        $this->policy = new ContainerPolicy($app->access, static::TYPE);
        $this->service = new ContainerService($this->containers, static::TYPE, $app->access, $app->lang);
        $this->overview = new ContainerOverview($app->pdo, C_TABLEPREFIX, $clientId, static::TYPE);
        $this->text = $app->lang[static::TYPE->key()];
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

        // Ein bestimmter Container
        if( $request->id !== null )
        {
            $container = $this->attempt('find', fn() => $this->containers->find($request->id));

            if( !$container ) {
                return $this->toDashboard();
            }

            return match( $action ) {
                null    => $this->show($request, $container),
                'edit'  => $this->edit($request, $container),
                default => $this->redirect()
            };
        }

        return match( $action ) {
            null, 'searchResult', 'trash' => $this->list($request),
            'new'                         => $this->create($request),
            'search'                      => $this->search($request, 'containerSearch.php'),
            'delete', 'deleteFinal'       => $this->delete($request),
            'clear'                       => $this->clear($request),
            'edit'                        => $this->redirect(),
            default                       => $this->reset($action)
        };
    }

    protected function page(
        string $template,
        array $data
    ): Response
    {
        return parent::page($template, $data + ['type' => static::TYPE, 'text' => $this->text]);
    }

    // Die Adresse heißt anders als der Bereich, weil "content/" und "media/" die Beiträge selbst zeigen
    protected function baseUrl(): string
    {
        return C_BACKEND_URL . static::ZONE .'/';
    }



    // Übersicht, Suchergebnisse, Papierkorb -------------------------------------------------------

    private function list(
        Request $request
    ): Response
    {
        $action = $request->action;

        // Ohne Suche keine Ergebnisse, ohne gelöschte Container kein Papierkorb
        if( ( $action === 'searchResult' && !$this->searchFields() ) || ( $action === 'trash' && !$this->hasTrash() ) ) {
            return $this->redirect();
        }

        $this->app->touch();

        $list = new ListState($_SESSION, static::ZONE, $request->param, ContainerOverview::SORT_FIELDS);

        if( $list->redirect !== null ) {
            return Response::redirect($this->url() . ( $list->redirect === '' ? '' : '?'. $list->redirect ));
        }

        $filter = in_array($request->param['filter'] ?? null, ContainerOverview::FILTERS, true) ? $request->param['filter'] : null;

        ['items' => $items, 'total' => $hits] = $this->attempt('overview', fn() => $list->view === 'overview' && $filter === null
            ? $this->overview->tree($list, self::openContainers())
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
            $buttons[] = $this->button('new'. ucfirst(static::TYPE->key()), 'blue', $this->url('new'), 'folder-plus');
            $script = cbShortcut('n', $this->url('new'));
        }

        elseif( $canClear ) {
            $buttons[] = ['dataModal' => 'lightboxDelete'] + $this->button('clearTrash', 'red');
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('containerOverview.php', [
            'h1' => $this->lang['headline'][[
                'overview' => static::TYPE->key() .'s',
                'searchResult' => $hits > 1 ? 'searchResults' : 'searchResult',
                'trash' => 'trash'
            ][$list->view]],
            'toptabs' => $this->tabs($action),
            'buttons' => $buttons,
            'script' => $script,
            'errors' => array_column(self::takeNotices(static::ZONE), 'text'),
            'list' => $list,
            'filter' => $filter,
            'items' => $items,
            'hits' => $hits,
            'pagination' => $hits > $list->itemsPerPage
                ? cbPagination($this->lang, $request->param, $list->urlSort, $list->urlOrder, $hits, $list->page, $list->itemsPerPage, $this->url())
                : null,
            'table' => ContainerOverview::columns($this->lang),
            'canClear' => $canClear
        ]);
    }

    // Container darunter für das Aufklappen in der Übersicht (Ajax\TreePart), null = kein Zugriff
    public function toggle(
        int $id
    ): ?array
    {
        if( !$this->policy->canView() ) {
            return null;
        }

        $_SESSION[static::ZONE]['overviewTree'][$id] = 1;

        return $this->attempt('toggle', fn() => $this->overview->branch($id, self::openContainers()), []);
    }

    // Aufgeklappte Container: [ID => 1]
    private static function openContainers(): array
    {
        $open = $_SESSION[static::ZONE]['overviewTree'] ?? null;

        return is_array($open) ? $open : [];
    }



    // Lesen und wiederherstellen ------------------------------------------------------------------

    private function show(
        Request $request,
        Container $container
    ): Response
    {
        $this->app->touch();

        $errors = array_column(self::takeNotices(self::noticeKey($container->id)), 'text');
        $parent = $container->parentId === null ? null : $this->attempt('parent', fn() => $this->containers->find($container->parentId));

        // Wiederherstellen geht nur, solange der Eltern-Container nicht selbst im Papierkorb liegt
        $parentActive = $container->parentId === null || ( $parent && !$parent->deleted );

        if( $this->csrf->valid($request, 'recover', $container->id) && $this->policy->canRestore($container) )
        {
            $error = $parentActive ? $this->restore($container) : 8;

            if( $error === null ) {
                return $this->redirect(null, $container->id);
            }

            $errors[] = $this->text['error'][$error];
        }

        $buttons = [];
        $script = null;
        $canRestore = $this->policy->canRestore($container) && $parentActive;
        $canDelete = $this->policy->canDelete();

        if( $canRestore ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        // Lässt sich der Container gerade nicht löschen, sagt das Fenster, warum
        if( $canDelete ) {
            $buttons[] = $container->deleted
                ? ['dataModal' => 'lightboxDeleteFinal'] + $this->button('deleteFinal', 'red')
                : ['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red');
        }

        if( $this->policy->canEdit($container) ) {
            $buttons[] = $this->button('edit', 'blue', $this->url('edit', $container->id), 'pencil');
            $script = cbShortcut('e', $this->url('edit', $container->id));
        }

        $unknown = ['date' => null, 'ugcId' => null];

        return $this->page('containerView.php', [
            'h1' => $container->name,
            'toptabs' => $this->tabs($container->deleted ? 'trash' : null, $container->id),
            'buttons' => $buttons,
            'script' => $script,
            'errors' => $errors,
            'access' => $this->app->access,
            'container' => $container,
            'parent' => $parent,
            'workflow' => $container->defaultWorkflow === null ? null : ( $this->attempt('workflows', fn() => $this->containers->workflows(), [])[$container->defaultWorkflow] ?? null ),
            'template' => $container->defaultTemplate === null ? null : ( $this->attempt('templates', fn() => $this->containers->templates($container->id), [])[$container->defaultTemplate] ?? null ),
            'history' => $this->attempt('history', fn() => $this->containers->history($container->id), ['created' => $unknown, 'changed' => $unknown]),
            'canRestore' => $canRestore,
            'canDelete' => $canDelete,
            'obstacle' => $canDelete ? $this->obstacle($container) : null
        ]);
    }

    // Rückgabe: null = wiederhergestellt, sonst Nummer der Meldung
    private function restore(
        Container $container
    ): ?int
    {
        // null = Abfrage fehlgeschlagen
        $taken = $this->attempt('name', fn() => $this->containers->nameTaken($container->name, $container->id));

        if( $taken ) {
            return 3;
        }

        return $taken === false && $this->attempt('restore', function() use ( $container ): bool {
            $this->containers->restore($container->id, $this->app->access->ugcId());
            return true;
        }, false) ? null : 14;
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
        Container $container
    ): Response
    {
        if( !$this->policy->canEdit($container) ) {
            return $this->redirect(null, $container->id);
        }

        return $this->form($request, $container);
    }

    // Maske anzeigen oder speichern, $container null = neuer Container
    private function form(
        Request $request,
        ?Container $container
    ): Response
    {
        $this->app->touch();

        $action = $container ? 'edit' : 'new';
        $back = $this->url(null, $container?->id);

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, $action, $container?->id) ) {
                return Response::redirect($back);
            }

            $form = $this->service->save($container, $request->postArray(static::TYPE->key()));

            // Gespeichert
            if( is_int($form) ) {
                return $this->redirect(null, $form);
            }
        }

        else
        {
            $form = $this->service->form($container);

            // Ein neuer Container beginnt im ersten Tab
            if( !$container ) {
                $_SESSION[static::ZONE]['tab'] = 1;
            }
        }

        return $this->page('containerEdit.php', [
            'h1' => $container ? $container->name : $this->lang['headline'][static::TYPE->key() .'New'],
            'toptabs' => $this->tabs($container ? null : 'new', $container?->id),
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url($action, $container?->id),
            'access' => $this->app->access,
            'container' => $container,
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

        $container = $id !== null && $this->policy->canDelete() && $this->csrf->valid($request, $request->action, $id)
            ? $this->attempt('find', fn() => $this->containers->find($id))
            : null;

        if( !$container ) {
            return $this->redirect();
        }

        // Endgültig löschen nur aus dem Papierkorb. Sonst steht der Grund auf der Seite des Containers.
        if( $container->deleted !== ( $request->action === 'deleteFinal' ) || $this->obstacle($container) !== null ) {
            return $this->redirect(null, $id);
        }

        $this->app->touch();

        $done = $this->attempt('delete', function() use ( $container ): bool
        {
            if( $container->deleted ) {
                $this->deleteForever($container->id);
            } else {
                $this->containers->moveToTrash($container->id, $this->app->access->ugcId());
            }

            return true;
        }, false);

        if( !$done ) {
            self::notify(self::noticeKey($id), false, $this->text['error'][12]);
            return $this->redirect(null, $id);
        }

        return $this->redirect($container->deleted ? 'trash' : null);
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
            $this->deleteForever();
            return true;
        }, false);

        if( !$done ) {
            self::notify(static::ZONE, false, $this->text['error'][13]);
        }

        return $this->redirect($done ? null : 'trash');
    }

    // Endgültig löschen, mit $id nur diesen einen. Dateien erst danach, wenn in der Datenbank alles geklappt hat.
    private function deleteForever(
        ?int $id = null
    ): void
    {
        $files = $this->containers->deleteFromTrash($id);
        cbMediaDeleteFiles($files);
    }

    // Warum lässt sich der Container gerade nicht löschen? null = nichts spricht dagegen
    private function obstacle(
        Container $container
    ): ?string
    {
        // Endgültig löschen: Auch Container darunter im Papierkorb gingen sonst verloren
        return $this->attempt('children', fn() => $this->containers->hasChildren($container->id, $container->deleted), true)
            ? $this->text['error'][$container->deleted ? 10 : 9]
            : null;
    }

    // Hinweise stehen für alle Bereiche zusammen in der Session, deshalb mit dem Namen des Bereichs
    private static function noticeKey(
        int $id
    ): string
    {
        return static::ZONE . $id;
    }

    protected function hasTrash(): bool
    {
        return $this->attempt('trash', fn() => $this->containers->hasTrash(), false);
    }
}
