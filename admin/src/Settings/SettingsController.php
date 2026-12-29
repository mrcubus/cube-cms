<?php

namespace Cube\Settings;

use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;

/* EINSTELLUNGEN: Startseite, die Bereiche stehen in der Subnavigation (View\SettingsNav) */

final class SettingsController extends AreaController
{
    protected const ZONE = 'settings';
    protected const AREA = 'settings';
    protected const SEARCHABLE = false;

    public function handle(
        Request $request
    ): Response
    {
        // Ohne einen einzigen Bereich gibt es hier nichts zu sehen
        if( !$this->navigation()['navSub']['items'] ) {
            return $this->toDashboard();
        }

        $this->app->touch();

        return $this->page('settings.php', []);
    }
}
