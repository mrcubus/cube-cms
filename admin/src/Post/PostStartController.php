<?php

namespace Cube\Post;

use Cube\Http\Request;
use Cube\Http\Response;

/* Beiträge und Medien ohne geöffneten Container: Startseite und die Suche über alle Container */

final class PostStartController extends PostPageController
{
    public function handle(
        Request $request
    ): Response
    {
        if( in_array($request->action, ['searchGlobal', 'searchGlobalReset'], true) ) {
            return $this->searchGlobal($request);
        }

        return $this->page('contentDashboard.php', []);
    }
}
