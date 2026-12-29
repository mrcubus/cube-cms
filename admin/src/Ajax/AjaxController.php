<?php

namespace Cube\Ajax;

use Cube\App;
use Cube\Http\Request;
use Cube\Http\Response;

/* Kleine Aufrufe des JavaScripts (ajax/ajax.php): Zustand der Oberfläche merken und Teile einer Seite nachladen */

// Fehlende oder ungültige Angaben beantwortet jede Aktion mit 400, fehlenden Zugriff mit 403, beides ohne Inhalt.
final class AjaxController
{
    public function __construct(
        private readonly App $app
    ) {}

    public function handle(
        Request $request
    ): Response
    {
        $param = $request->param;

        return match( $request->action ) {
            // Merken
            'tab'              => $this->remembered(UiState::tab($param)),
            'subnav'           => $this->remembered(UiState::subnav($param)),
            'embed'            => $this->remembered(UiState::embed($param)),

            // Nachladen
            'toggleItem'       => ( new TreePart($this->app) )->handle($param),
            'addRelation'      => ( new EmbedPart($this->app) )->handle($param),
            'relationSubfield' => ( new SubfieldPart($this->app) )->handle($param),

            default            => Response::error(400)
        };
    }

    private function remembered(
        bool $valid
    ): Response
    {
        return $valid ? Response::html('') : Response::error(400);
    }
}
