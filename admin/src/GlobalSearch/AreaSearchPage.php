<?php

namespace Cube\GlobalSearch;

use Cube\App;
use Cube\Http\Request;
use Cube\Overview\ListState;
use PDOException;

/* Allgemeine Suche eines Bereichs: alle Container, Ordner oder Gruppen auf einmal (?action=searchGlobal) */

// Die Controller der Bereiche rufen sie über AreaController::searchGlobal() auf. Suchbegriff, Auswahl der Container,
// Sortierung und Seite stehen in $_SESSION[Bereich]['searchGlobal'], Blättern und Sortieren behalten den Begriff also.
final class AreaSearchPage
{
    private const VIEW = 'searchGlobal';

    private readonly AreaSearch $search;

    public function __construct(
        private readonly App $app,
        private readonly string $area,
        private readonly string $baseUrl
    )
    {
        $this->search = AreaSearch::create($app->pdo, $app->permission, $area);
    }

    public function canSearch(): bool
    {
        return $this->search->canSearch();
    }

    // Rückgabe: Angaben für tpl/searchGlobal.php oder die Adresse, zu der umgeleitet wird
    public function handle(
        Request $request
    ): array|string
    {
        if( $request->action === 'searchGlobalReset' ) {
            ListState::reset($_SESSION, $this->area, self::VIEW);
            return $this->url();
        }

        $filter = $request->param['filter'] ?? null;
        $filter = isset($this->search::FILTERS[(string)$filter]) ? $filter : null;
        $param = ['filter' => $filter] + $request->param;

        // Ein neuer Begriff beginnt auf Seite 1
        $term = $request->query('s');

        if( $term !== null && ( $term = mb_substr(trim($term), 0, 200) ) !== $this->saved('term', '') ) {
            $this->remember('term', $term);
        }

        $containers = $this->attempt(fn() => $this->search->containers(), []);
        $selected = array_values(array_intersect($this->saved('containers', []), array_keys($containers)));

        // Container an- oder abwählen, 0 = alle. Umleiten, damit ein Neuladen nicht erneut umschaltet.
        $toggle = $request->query('in');

        if( $toggle !== null && ctype_digit($toggle) ) {
            $this->remember('containers', self::toggle($selected, (int)$toggle, $containers));
            return $this->url($filter);
        }

        // Eine andere Anzahl je Seite beginnt auf Seite 1
        if( in_array((int)( $param['items'] ?? 0 ), ListState::ITEMS_PER_PAGE, true) && isset($_SESSION[$this->area][self::VIEW]) ) {
            unset($_SESSION[$this->area][self::VIEW]['page']);
        }

        $list = $this->listState($param);

        if( $list->redirect !== null ) {
            return $list->redirect === '' ? $this->url() : $this->baseUrl .'?'. $list->redirect;
        }

        $term = $this->saved('term', '');
        $tooShort = $term !== '' && mb_strlen($term) < AreaSearch::MIN_LENGTH;
        $active = $term !== '' && !$tooShort;

        ['items' => $items, 'hits' => $hits] = $active
            ? $this->attempt(fn() => $this->search->page($term, $filter, $selected, $list, $this->app->lang), ['items' => [], 'hits' => 0])
            : ['items' => [], 'hits' => 0];

        // Die Seite gibt es nicht (mehr)
        if( $hits > 0 && !$list->pageExists($hits) ) {
            $list->forgetPage();
            return $this->url($filter);
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        $tree = self::tree($containers);

        return [
            'param' => $param,
            'term' => $term,
            'active' => $active,  # Wurde gesucht?
            'notice' => $tooShort ? $this->app->lang['globalSearch']['tooShort'] : null,
            'list' => $list,
            'table' => $this->search->columns($this->app->lang),
            'items' => $items,
            'hits' => $hits,
            'filters' => $this->search::FILTERS,
            'filter' => $filter,
            'isChanged' => $list->isChanged() || $filter !== null,
            'containers' => $tree,
            'selected' => $selected,
            'containerLabel' => $this->containerLabel($selected, $tree),
            'pagination' => $hits > $list->itemsPerPage
                ? cbPagination($this->app->lang, $param, $list->urlSort, $list->urlOrder, $hits, $list->page, $list->itemsPerPage, $this->baseUrl)
                : null
        ];
    }

    private function listState(
        array $param
    ): ListState
    {
        $fields = $this->area === 'media' ? PostSearch::MEDIA_SORT_FIELDS : $this->search::SORT_FIELDS;

        return new ListState($_SESSION, $this->area, $param, $fields, ...$this->search::DEFAULT_SORT);
    }

    // Suchseite, sie behält alles Gemerkte
    private function url(
        ?string $filter = null
    ): string
    {
        return $this->baseUrl .'?'. cbBuildQuery(['action' => self::VIEW] + ( $filter === null ? [] : ['filter' => $filter] ));
    }

    public function resetUrl(): string
    {
        return $this->baseUrl .'?'. cbBuildQuery(['action' => 'searchGlobalReset']);
    }

    private function saved(
        string $key,
        string|array $default
    ): string|array
    {
        $value = $_SESSION[$this->area][self::VIEW][$key] ?? $default;

        return gettype($value) === gettype($default) ? $value : $default;
    }

    // Leeres wird nicht gemerkt, sonst gäbe es immer etwas zum Zurücksetzen. Danach geht es auf Seite 1 weiter.
    private function remember(
        string $key,
        string|array $value
    ): void
    {
        $state = [$key => $value] + ( $_SESSION[$this->area][self::VIEW] ?? [] );
        unset($state['page']);

        $_SESSION[$this->area][self::VIEW] = array_filter($state, fn($value) => $value !== '' && $value !== []);

        if( !$_SESSION[$this->area][self::VIEW] ) {
            ListState::reset($_SESSION, $this->area, self::VIEW);
        }
    }

    private static function toggle(
        array $selected,
        int $id,
        array $containers
    ): array
    {
        return match( true ) {
            $id === 0                         => [],
            !isset($containers[$id])          => $selected,
            in_array($id, $selected, true) => array_values(array_diff($selected, [$id])),
            default                           => [...$selected, $id]
        };
    }

    // Container als Baum untereinander, gleichnamige lassen sich sonst nicht unterscheiden:
    // [ID => ['name' => ..., 'label' => Pfad, 'level' => Ebene ab 0]]
    private static function tree(
        array $containers
    ): array
    {
        $tree = [];

        $add = function( ?int $parentId, int $level, string $path ) use ( &$add, &$tree, $containers ): void
        {
            foreach( $containers as $id => $container )
            {
                // Einen Container, den der Benutzer nicht sieht, gibt es auch als Eltern-Container nicht
                $parent = isset($containers[(int)$container['parentId']]) ? $container['parentId'] : null;

                if( $parent === $parentId && !isset($tree[$id]) ) {
                    $label = ( $path === '' ? '' : "$path › " ) . $container['name'];
                    $tree[$id] = ['name' => $container['name'], 'label' => $label, 'level' => $level];
                    $add($id, $level + 1, $label);
                }
            }
        };
        $add(null, 0, '');

        // Verweisen Container im Kreis aufeinander, fehlen sie noch
        foreach( array_diff_key($containers, $tree) as $id => $container ) {
            $tree[$id] = ['name' => $container['name'], 'label' => $container['name'], 'level' => 0];
        }

        return $tree;
    }

    // Text der Auswahl: alle, ein Container oder die Anzahl
    private function containerLabel(
        array $selected,
        array $tree
    ): string
    {
        $texts = $this->app->lang['searchGlobal'];

        return match( count($selected) ) {
            0       => $texts['containerAll'][$this->area],
            1       => $tree[$selected[0]]['label'],
            default => sprintf($texts['containerCount'][$this->area], count($selected))
        };
    }

    private function attempt(
        callable $query,
        array $default
    ): array
    {
        try {
            return $query();
        } catch( PDOException $e ) {
            error_log("PDO error AreaSearchPage {$this->area}: ". $e->getMessage());
            return $default;
        }
    }

    // Subnavigation eines Bereichs: Mit dem Recht dazu steht die Allgemeine Suche an erster Stelle
    public static function navigation(
        App $app,
        string $area,
        string $baseUrl,
        ?array $items,
        bool $active  # Ist sie geöffnet?
    ): ?array
    {
        if( !AreaSearch::create($app->pdo, $app->permission, $area)->canSearch() ) {
            return $items;
        }

        return ['searchGlobal' => [
            'active' => $active,
            'icon' => cbRenderSvg(C_BACKEND_PATH .'img/icon/search.svg'),
            'title' => $app->lang['searchGlobal']['nav'][$area],
            'url' => $baseUrl .'?'. cbBuildQuery(['action' => self::VIEW])
        ]] + ( $items ?? [] );
    }
}
