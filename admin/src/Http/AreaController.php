<?php

namespace Cube\Http;

use Closure;
use Cube\App;
use Cube\GlobalSearch\AreaSearchPage;
use Cube\Overview\ListState;
use Cube\View\SettingsNav;
use Cube\View\View;
use PDOException;

/* Gemeinsames der Bereiche, die Einträge auflisten, suchen und bearbeiten */

// Den Ablauf je Aktion legt der Controller des Bereichs in handle() fest, z.B. RoleController.
abstract class AreaController
{
    protected const ZONE = '';  # Bereich in der Session, z.B. settingsRole
    protected const AREA = '';  # Name in der Adresse und bei den Rechten, z.B. role

    // Gibt es eine Suche? Ohne sie entfallen die Reiter dafür.
    protected const SEARCHABLE = true;

    // Text des Reiters für einen einzelnen Eintrag, siehe $lang['toptab']
    protected const ENTRY_TAB = 'content';

    // Sortierung oder Suche vergessen: Aktion => [Ansichten in der Session, Aktion der Seite danach]
    protected const RESETS = [];

    protected readonly array $lang;
    protected readonly Csrf $csrf;

    public function __construct(
        protected readonly App $app
    )
    {
        $this->lang = $app->lang;
        $this->csrf = new Csrf($this->zone(), $app->access->ugcId());
    }

    abstract public function handle(
        Request $request
    ): Response;

    // Bereich in der Session und bei den Formularen. Beiträge und Medien teilen sich ihre Controller und überschreiben das.
    protected function zone(): string
    {
        return static::ZONE;
    }



    // Suche ---------------------------------------------------------------------------------------

    protected function search(
        Request $request,
        string $template,
        ?string $icon = null,                # Symbol des Knopfs "Suchen"
        int|array|null $containerId = null,  # Gruppe, Ordner oder Container, in denen gesucht wird
        ?int $fieldId = null                 # Im Auswahl-Dialog: Feld, für das ausgewählt wird
    ): Response
    {
        foreach( ['cbSearchArray', 'cbSearchSet', 'cbSearchLine', 'cbSearchFields'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        // Alle durchsuchbaren Felder
        $available = $this->searchableFields();

        $errors = [];
        $fields = $request->isSubmitted() ? $request->postArray('search') : $this->searchFields();

        if( $fields || $request->isSubmitted() )
        {
            $result = cbSearchArray($this->lang, $fields, $containerId, $available);
            $fields = $result['data'];

            if( $request->isSubmitted() )
            {
                $errors = $result['error'];

                // Suche merken und Ergebnisse von der ersten Seite an zeigen
                if( !$errors ) {
                    $this->forgetResults();

                    $store = &$this->store();
                    $store[$this->storeKey()]['search'] = ['fields' => $fields];

                    return $this->redirect('searchResult');
                }
            }
        }

        // Leere Suchzeile
        $fields = $fields ?: [cbRandomString() => [cbRandomString() => [
            'condition' => 'include',
            'field' => 0,
            'operator' => 'equal',
            'type' => 'text',
            'value' => ''
        ]]];

        return $this->page($template, [
            'h1' => $this->lang['headline']['search'],
            'toptabs' => $this->tabs('search'),
            'buttons' => [
                ...( $this->searchFields() ? [$this->resetButton('resetSearch')] : [] ),
                ['dataSubmit' => 'formSubmit'] + $this->button('search', 'blue', icon: $icon)
            ],
            'errors' => $errors,
            'formUrl' => $this->url('search'),
            'search' => cbSearchSet($this->lang, $this->zone(), $containerId, $fieldId, $fields, 'default', $available)
        ]);
    }

    // Felder, nach denen sich suchen lässt
    protected function searchableFields(): array
    {
        return cbSearchFields($this->lang, $this->app->pdo, $this->app->permission, $this->zone(), null);
    }

    // Darf der Benutzer hier suchen? Bereiche mit einem eigenen Recht dafür überschreiben das.
    protected function canSearch(): bool
    {
        return static::SEARCHABLE;
    }

    // Suchfelder der aktiven Suche, leer = keine Suche
    protected function searchFields(): array
    {
        $fields = $this->store()[$this->storeKey()]['search']['fields'] ?? null;

        return is_array($fields) ? $fields : [];
    }

    // Vor einer neuen Suche: Ergebnisse wieder von der ersten Seite an, die Sortierung bleibt
    protected function forgetResults(): void
    {
        $store = &$this->store();
        unset($store[$this->storeKey()]['searchResult']['page']);
    }



    // Allgemeine Suche: alle Container des Bereichs auf einmal (Aktionen searchGlobal und searchGlobalReset)
    protected function searchGlobal(
        Request $request
    ): Response
    {
        $page = new AreaSearchPage($this->app, $this->zone(), $this->baseUrl());

        if( !$page->canSearch() ) {
            return Response::redirect($this->baseUrl());
        }

        $result = $page->handle($request);

        if( is_string($result) ) {
            return Response::redirect($result);
        }

        return $this->page('searchGlobal.php', [
            'buttons' => $result['isChanged'] ? [['ghost' => true] + $this->button('reset', 'white', $page->resetUrl(), 'arrow-back-up')] : [],
            'searchGlobal' => $result
        ]);
    }

    protected function reset(
        string $action
    ): Response
    {
        [$views, $next] = static::RESETS[$action];

        $this->app->touch();
        ListState::reset($this->store(), $this->storeKey(), ...$views);

        return $this->redirect($next);
    }

    // Sortierung und Suche stehen in store()[storeKey()], normalerweise also in $_SESSION[Zone]
    protected function &store(): array
    {
        return $_SESSION;
    }

    protected function storeKey(): string
    {
        return $this->zone();
    }



    // Bausteine der Seiten ------------------------------------------------------------------------

    protected function page(
        string $template,
        array $data
    ): Response
    {
        return Response::html($this->view($this->navigation())->page($template, $data));
    }

    // Vorlagen mit den Angaben, die jede braucht
    protected function view(
        array $shared = []
    ): View
    {
        return new View([
            'baseUrl' => $this->baseUrl(),
            'csrf' => $this->csrf,
            'lang' => $this->lang,
            'param' => $this->app->param,
            'permission' => $this->app->permission,
            'timeFormat' => $this->app->timeFormat,
            'zone' => $this->zone()
        ] + $shared);
    }

    // Punkt der Hauptnavigation und Subnavigation
    protected function navigation(): array
    {
        return [
            'navMain' => 'settings',
            'navSub' => SettingsNav::build($this->app->access, $this->lang, static::AREA)
        ];
    }

    // Reiter oben auf der Seite, mit $id gibt es einen für den Eintrag selbst
    protected function tabs(
        ?string $active,
        ?int $id = null
    ): array
    {
        $onOverview = $active === null && $id === null;

        $tabs = [
            $this->tab('overview', $this->url(), $onOverview) + ( $onOverview ? [] : ['icon' => cbRenderSvg(C_BACKEND_PATH .'img/icon/arrow-left.svg')] )
        ];

        if( $id !== null ) {
            $tabs[] = $this->tab(static::ENTRY_TAB, $this->url(null, $id), true);
        }

        if( $this->canSearch() ) {
            $tabs[] = $this->tab('search', $this->url('search'), $active === 'search');
        }

        if( $this->canSearch() && $this->searchFields() ) {
            $tabs[] = $this->tab('searchResult', $this->url('searchResult'), $active === 'searchResult');
        }

        if( $this->hasTrash() ) {
            $tabs[] = $this->tab('trash', $this->url('trash'), $active === 'trash');
        }

        return $tabs;
    }

    protected function tab(
        string $text,
        string $url,
        bool $active
    ): array
    {
        return ['active' => $active, 'name' => cbHtml($this->lang['toptab'][$text]), 'url' => $url];
    }

    // Knopf für cbButtons(), ohne $url löst er per JavaScript etwas aus
    protected function button(
        string $text,
        string $color,
        string $url = 'javascript:;',
        ?string $icon = null
    ): array
    {
        return [
            'color' => $color,
            'icon' => $icon ? cbRenderSvg(C_BACKEND_PATH ."img/icon/$icon.svg") : null,
            'name' => cbHtml($this->lang['button'][$text]),
            'url' => $url
        ];
    }

    protected function resetButton(
        string $action
    ): array
    {
        return ['ghost' => true] + $this->button('reset', 'white', $this->url($action), 'arrow-back-up');
    }



    // Hilfen --------------------------------------------------------------------------------------

    protected function url(
        ?string $action = null,
        ?int $id = null
    ): string
    {
        $query = array_filter(['action' => $action, 'id' => $id], fn($value) => $value !== null);

        return $this->baseUrl() . ( $query ? '?'. cbBuildQuery($query) : '' );
    }

    protected function baseUrl(): string
    {
        return C_BACKEND_URL . static::AREA .'/';
    }

    // Ohne Aktion zur Übersicht, mit $id zum Eintrag
    protected function redirect(
        ?string $action = null,
        ?int $id = null
    ): Response
    {
        return Response::redirect($this->url($action, $id));
    }

    protected function toDashboard(): Response
    {
        return Response::redirect(C_BACKEND_URL .'dashboard/');
    }

    // Hinweis merken, den die Seite des Eintrags einmal anzeigt. Bereiche ohne Einträge nehmen statt der ID ihren Namen.
    protected static function notify(
        int|string $id,
        bool $success,
        string $text
    ): void
    {
        $_SESSION['userNotice'][$id][] = ['type' => $success ? 'success' : 'error', 'text' => $text];
    }

    protected static function takeNotices(
        int|string $id
    ): array
    {
        $notices = $_SESSION['userNotice'][$id] ?? [];
        unset($_SESSION['userNotice'][$id]);

        return $notices;
    }

    // Liegt etwas im Papierkorb? Dann gibt es den Reiter dafür. Bereiche mit Papierkorb überschreiben das.
    protected function hasTrash(): bool
    {
        return false;
    }

    // Datenbankzugriff ausführen. Ein Fehler wird protokolliert, dann gilt $default.
    protected function attempt(
        string $what,
        Closure $query,
        mixed $default = null
    ): mixed
    {
        try {
            return $query();
        } catch( PDOException $e ) {
            error_log("PDO error ". static::class ." $what: ". $e->getMessage());
            return $default;
        }
    }
}
