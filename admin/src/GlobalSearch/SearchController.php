<?php

namespace Cube\GlobalSearch;

use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;

/* Globale Suche: Suchfeld im Kopf */

// Sucht in allen Bereichen, die der Benutzer sehen darf. Die letzte Suche bleibt gemerkt ($_SESSION['globalSearch']),
// solange sie nicht zurückgesetzt wird: Die Hauptnavigation (cbNavMain) zeigt dann den Punkt "Suche".
final class SearchController extends AreaController
{
    protected const ZONE = 'search';
    protected const AREA = 'search';
    protected const SEARCHABLE = false;

    private const LIMIT = 100;     # Höchstzahl der Treffer je Bereich
    private const LIMIT_ALL = 10;  # Davon gezeigt, wenn alle Bereiche zu sehen sind

    public function handle(
        Request $request
    ): Response
    {
        // Ohne Mandant gibt es nichts zu durchsuchen
        if( empty($this->app->permission['clientId']) || !in_array($request->action, [null, 'reset'], true) ) {
            return $this->toDashboard();
        }

        if( $request->action === 'reset' ) {
            unset($_SESSION['globalSearch']);
            return $this->toDashboard();
        }

        return $this->show($request);
    }

    private function show(
        Request $request
    ): Response
    {
        $saved = $this->saved();

        // Ohne Suchbegriff in der Adresse gilt die gemerkte Suche. Eine neue zeigt wieder alle Bereiche.
        $term = $request->query('s');
        $filter = $term === null ? $saved['filter'] : $request->param['filter'];
        $term = mb_substr(trim($term ?? $saved['term'] ?? ''), 0, 200);

        $url = $term === '' ? null : $this->attempt('jump', fn() => ( new PostJump($this->app->pdo, C_TABLEPREFIX) )->find($term, $this->app->permission));

        if( $url !== null ) {
            return Response::redirect($url);
        }

        $notice = match( true ) {
            $term === ''                                => 'empty',
            mb_strlen($term) < AreaSearch::MIN_LENGTH   => 'tooShort',
            default                                     => null
        };
        $sections = [];

        if( $notice === null )
        {
            $sections = $this->sections($term);

            // Ein Bereich ohne Treffer oder ein unbekannter: alle zeigen
            $filter = isset($sections[(string)$filter]) ? $filter : null;

            $_SESSION['globalSearch'] = ['clientId' => $this->app->permission['clientId'], 'term' => $term, 'filter' => $filter];
        }

        include_once C_BACKEND_PATH .'function/function.cbBuildTable.php';
        include_once C_BACKEND_PATH .'function/function.cbWorkflowBadge.php';

        return $this->page('search.php', [
            'buttons' => $notice === null || $saved['term'] !== null ? [$this->resetButton('reset')] : [],
            'globalSearchTerm' => $term,  # Füllt auch das Suchfeld im Kopf
            'notice' => $notice === null ? null : $this->lang['globalSearch'][$notice],
            'sections' => $sections,
            'filter' => $filter,
            'limit' => self::LIMIT,
            'limitAll' => self::LIMIT_ALL
        ]);
    }

    // Bereiche mit Treffern: [Bereich => ['icon', 'name', 'headings', 'items', 'more']]
    private function sections(
        string $term
    ): array
    {
        $sections = [];

        foreach( AreaSearch::AREAS as $area => $icon )
        {
            $search = AreaSearch::create($this->app->pdo, $this->app->permission, $area);
            $result = $this->attempt($area, fn() => $search->preview($term, self::LIMIT), ['items' => []]);

            if( $result['items'] ) {
                $sections[$area] = $result + [
                    'icon' => cbRenderSvg(C_BACKEND_PATH ."img/icon/$icon.svg"),
                    'name' => $this->lang['navMain'][$area],
                    'headings' => $search->previewHeadings($this->lang)
                ];
            }
        }

        return $sections;
    }

    // Gemerkte Suche, sie gilt nur für den Mandanten, in dem sie ausgeführt wurde
    private function saved(): array
    {
        $saved = $_SESSION['globalSearch'] ?? [];

        return isset($saved['term'], $saved['clientId']) && $saved['clientId'] == $this->app->permission['clientId']
            ? ['term' => (string)$saved['term'], 'filter' => $saved['filter'] ?? null]
            : ['term' => null, 'filter' => null];
    }

    protected function navigation(): array
    {
        return ['navMain' => 'search'];
    }
}
