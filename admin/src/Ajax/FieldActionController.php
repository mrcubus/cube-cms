<?php

namespace Cube\Ajax;

use Cube\App;
use Cube\FieldAction\ActionRunner;
use Cube\Field\FieldRepository;
use Cube\Http\Csrf;
use Cube\Http\Request;
use Cube\Http\Response;
use PDOException;

/* Feldtyp "Aktion": Knopf in der Bearbeiten-Maske, der Werte an eine fremde Adresse schickt und mit der Antwort Felder füllt */

// Gespeichert wird nichts, die neuen Werte trägt das JavaScript nur ins Formular ein (siehe cbContentEditAction).
final class FieldActionController
{
    private readonly FieldRepository $fields;

    public function __construct(
        private readonly App $app
    )
    {
        $this->fields = new FieldRepository($app->pdo, C_TABLEPREFIX, (int)$app->permission['clientId']);
    }

    public function handle(
        Request $request
    ): Response
    {
        $fieldId = $request->postId('field');
        $containerId = $request->postId('container');
        $zone = $request->text('zone');

        // Die Adresse und alles andere kommt aus der Datenbank, nie aus dem Aufruf
        $config = $fieldId && $containerId && $this->isAllowed($request, $zone, $fieldId, $containerId)
            ? $this->read(fn() => $this->fields->actionConfig($fieldId, $containerId, $zone))
            : null;

        if( empty($config['url']) ) {
            return Response::json(['ok' => false, 'message' => $this->app->lang['fieldAction']['errorAccess']], 403);
        }

        $this->app->touch();

        // Der fremde Dienst kann dauern: Session freigeben, sonst warten andere Seiten des Benutzers so lange
        session_write_close();

        $values = json_decode($request->text('values'), true);

        $runner = new ActionRunner($this->app->lang, $config, $this->read(fn() => $this->fields->actionFields($containerId)));

        return Response::json($runner->run(is_array($values) ? $values : []));
    }

    // Knopf aus einer Maske von uns, und der Benutzer darf in diesem Container Beiträge anlegen oder bearbeiten
    private function isAllowed(
        Request $request,
        string $zone,
        int $fieldId,
        int $containerId
    ): bool
    {
        $access = $this->app->access;

        return in_array($zone, ['content', 'media'], true)
            && ( new Csrf($zone, $access->ugcId()) )->valid($request, 'fieldAction', $fieldId, false)
            && ( $access->container($zone, 'edit', $containerId) || $access->container($zone, 'new', $containerId) );
    }

    private function read(
        callable $query
    ): array
    {
        try {
            return $query() ?? [];
        } catch( PDOException $e ) {
            error_log('PDO error FieldActionController: '. $e->getMessage());
            return [];
        }
    }
}
