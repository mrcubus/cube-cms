<?php

namespace Cube\Overview;

/* Sortierung, Reihenfolge, Einträge pro Seite und Seite einer Übersicht, Suche oder eines Papierkorbs */

// Angaben aus der URL gelten und werden in der Session gemerkt, sonst gilt das Gemerkte, sonst der Standard.
// Jeder Bereich (Zone) merkt sich Übersicht, Suchergebnisse und Papierkorb getrennt: $_SESSION[Zone][Ansicht].
// Bei Benutzern ist jede Gruppe eine eigene Zone in $_SESSION['user'].
//
// Verwendung:
//   $list = new ListState($_SESSION, 'settingsRole', $param, ['id', 'name']);
//   Ist $list->redirect nicht null, dorthin umleiten (Query-String ohne "?", leer = Übersicht).
//   Nach dem Lesen: Gibt es die Seite nicht (mehr), $list->forgetPage() und umleiten.
final class ListState
{
    public const ITEMS_PER_PAGE = [10, 25, 50, 100];

    public readonly string $view;       # overview|searchResult|trash|searchGlobal
    public readonly array $sortFields;  # Erlaubte Sortierfelder dieser Ansicht
    public readonly string $sort;
    public readonly string $order;      # asc|desc
    public readonly int $itemsPerPage;
    public readonly int $page;
    public readonly ?string $redirect;

    // Nur gesetzt, wenn nicht der Standard gilt (für Links der Seitenzahlen)
    public readonly string $urlSort;
    public readonly string $urlOrder;

    private array $session;

    public function __construct(
        array &$session,                 # $_SESSION oder der Teil davon mit den Zonen
        private readonly string $zone,
        private readonly array $param,   # URL-Parameter
        array $sortFields,               # Sortierfelder, im Papierkorb kommt "changed" dazu
        string $defaultSort = 'name',   # Standard der Übersicht und Suchergebnisse
        string $defaultOrder = 'asc',
        int $defaultItems = 25
    )
    {
        $this->session = &$session;
        $this->view = self::viewOf($param['action'] ?? null);

        $isTrash = $this->view === 'trash';
        $this->sortFields = $isTrash ? array_values(array_unique(['changed', ...$sortFields])) : $sortFields;

        $sort = $param['sort'] ?? null;

        // Unerlaubtes Sortierfeld: nichts merken, zurück zur Übersicht
        $valid = $sort === null || in_array($sort, $this->sortFields, true);

        $this->urlSort = $valid ? (string)$this->remember('sort', $sort, $this->sortFields) : '';
        $this->sort = $this->urlSort ?: ( $isTrash ? 'changed' : ( in_array($defaultSort, $sortFields, true) ? $defaultSort : 'name' ) );
        $this->urlOrder = $valid ? (string)$this->remember('order', $param['order'] ?? null, ['asc', 'desc']) : '';
        $this->order = $this->urlOrder ?: ( $isTrash || $defaultOrder === 'desc' ? 'desc' : 'asc' );
        $this->itemsPerPage = ( $valid ? $this->remember('items', isset($param['items']) ? (int)$param['items'] : null, self::ITEMS_PER_PAGE) : null ) ?? ( in_array($defaultItems, self::ITEMS_PER_PAGE, true) ? $defaultItems : 25 );

        // Begrenzt, damit offset() nicht überläuft
        $page = min((int)( $param['page'] ?? 0 ), 1000000000);

        if( !$valid ) {
            $this->page = 1;
            $this->redirect = '';
        }

        // Der Link auf Seite 1 führt zur Adresse ohne "page", alle anderen Angaben bleiben
        elseif( $page === 1 ) {
            $this->forgetPage();
            $this->page = 1;
            $this->redirect = cbBuildQuery(array_filter(array_diff_key($param, ['page' => 1]), fn($value) => $value != ''));
        }

        else {
            if( $page > 1 ) {
                $this->session[$zone][$this->view]['page'] = $page;
            }
            $this->page = max(1, (int)( $this->session[$zone][$this->view]['page'] ?? 1 ));
            $this->redirect = null;
        }
    }

    // Name der Ansicht zu einer Aktion aus der URL
    public static function viewOf(
        ?string $action
    ): string
    {
        return in_array($action, ['searchResult', 'trash', 'searchGlobal'], true) ? $action : 'overview';
    }

    // Gemerkte Angaben löschen, z.B. 'overview'. Leere Reste verschwinden aus der Session.
    public static function reset(
        array &$session,
        string $zone,
        string ...$views
    ): void
    {
        foreach( $views as $view ) {
            unset($session[$zone][$view]);
        }

        if( empty($session[$zone]) ) {
            unset($session[$zone]);
        }
    }

    public function offset(): int
    {
        return ( $this->page - 1 ) * $this->itemsPerPage;
    }

    // Gibt es die aktuelle Seite bei so vielen Treffern?
    public function pageExists(
        int $hits
    ): bool
    {
        return $this->page <= max(1, (int)ceil($hits / $this->itemsPerPage));
    }

    // Wurde etwas gemerkt? Dann gibt es den Knopf "Zurücksetzen".
    public function isChanged(): bool
    {
        return isset($this->session[$this->zone][$this->view]);
    }

    public function forgetPage(): void
    {
        unset($this->session[$this->zone][$this->view]['page']);

        if( empty($this->session[$this->zone][$this->view]) ) {
            self::reset($this->session, $this->zone, $this->view);
        }
    }

    // URL-Parameter für die Links "Einträge pro Seite"
    public function itemsQuery(): array
    {
        return array_filter(array_intersect_key($this->param, array_flip(['action', 'container', 'field', 'filter', 'group', 'hash', 'lightbox', 'order', 'page', 'sort'])));
    }

    // Angabe aus der URL merken oder die gemerkte liefern, null = keine erlaubte
    private function remember(
        string $key,
        string|int|null $value,
        array $allowed
    ): string|int|null
    {
        if( $value !== null && in_array($value, $allowed, true) ) {
            $this->session[$this->zone][$this->view][$key] = $value;
            return $value;
        }

        $saved = $this->session[$this->zone][$this->view][$key] ?? null;

        // Ältere Bereiche merken sich die Anzahl als Text
        if( $key === 'items' && $saved !== null ) {
            $saved = (int)$saved;
        }

        return in_array($saved, $allowed, true) ? $saved : null;
    }
}
