<?php

namespace Cube\Login;

use Cube\App;
use Cube\Http\Request;
use Cube\Http\Response;
use PDOException;

/* In einen anderen Mandanten wechseln, ohne sich neu anzumelden */

// Danach geht es immer zum Dashboard. Klappt der Wechsel nicht, bleibt man im bisherigen Mandanten angemeldet.
final class ClientSwitchController
{
    public function __construct(
        private readonly App $app
    ) {}

    public function handle(
        Request $request
    ): Response
    {
        $permission = $this->app->permission;
        $clientId = $request->id;

        // Nur Mandanten, die auch in der Auswahl im Kopf stehen
        if( $clientId !== null && array_key_exists($clientId, $permission['clients']) && $clientId !== (int)$permission['clientId'] )
        {
            try {
                ( new LoginRepository($this->app->pdo, C_TABLEPREFIX) )->switchClient($this->app->access, $clientId, $_SESSION['sessionId'], $_SERVER['REMOTE_ADDR']);
            } catch( PDOException $e ) {
                error_log('PDO error ClientSwitchController: '. $e->getMessage());
            }
        }

        return Response::redirect(C_BACKEND_URL .'dashboard/');
    }
}
