<?php

namespace Cube\Client;

use Cube\App;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\View\View;
use PDO;
use PDOException;

/* Link zu einem Eintrag, der zu einem anderen Mandanten gehört */

// Jede Seite sieht nur den geöffneten Mandanten. Statt dort nichts zu finden, bietet diese Seite den Wechsel an, aber nur zu
// Mandanten, die auch in der Auswahl im Kopf stehen. Was man dort sehen darf, prüft danach wie immer der Bereich selbst.
final class ClientLink
{
    // Bereich => [Parameter in der Adresse => Tabelle], der erste vorhandene Parameter zählt
    private const AREAS = [
        'apis'             => ['id' => 'api'],
        'approval'         => ['id' => 'approval_process'],
        'content'          => ['id' => 'posts', 'container' => 'content_container'],
        'fields'           => ['container' => 'content_container'],
        'group'            => ['id' => 'group'],
        'media'            => ['id' => 'posts', 'container' => 'content_container'],
        'role'             => ['id' => 'role'],
        'rule'             => ['id' => 'rule', 'container' => 'rule_container'],
        'rules'            => ['container' => 'content_container'],
        'settingsContent'  => ['id' => 'content_container'],
        'settingsMedia'    => ['id' => 'content_container'],
        'settingsRule'     => ['id' => 'rule_container'],
        'settingsTemplate' => ['id' => 'template_container'],
        'structure'        => ['container' => 'content_container'],
        'template'         => ['id' => 'template', 'container' => 'template_container'],
        'user'             => ['id' => 'user_group_client', 'group' => 'group'],
        'workflow'         => ['id' => 'workflow']
    ];

    // Inhalte der Mandanten sind für Superadmins gesperrt, ein Wechsel hilft ihnen dort nicht
    private const SUPERADMIN_AREAS = ['group', 'user'];

    public function __construct(
        private readonly App $app
    ) {}

    // Darf changeClient/ hierhin weiterleiten? Nur Adressen, wie page() sie baut, nie auf eine fremde Website.
    public static function isTarget(
        string $target
    ): bool
    {
        return preg_match('~^([a-zA-Z]+)/\?(?:action=edit&)?([a-z]+)=\d+$~D', $target, $m) === 1 && isset(self::AREAS[$m[1]][$m[2]]);
    }

    // null = kein Eintrag eines anderen Mandanten, die Seite läuft normal weiter
    public function page(
        Request $request,
        string $area
    ): ?Response
    {
        $permission = $this->app->permission;
        $clients = $permission['clients'] ?? [];
        $tables = self::AREAS[$area] ?? [];

        // Im Rahmen (Lightbox) gibt es keinen Kopf und keinen Wechsel
        if(
            count($clients) < 2 || !$tables || !empty($permission['twoFactorSetup']) || !empty($request->param['lightbox']) ||
            ( $this->app->access->isSuperadmin() && !in_array($area, self::SUPERADMIN_AREAS, true) )
        ) {
            return null;
        }

        $key = array_key_first(array_intersect_key($tables, array_filter($request->param, fn($value) => $value !== null)));

        if( $key === null ) {
            return null;
        }

        $id = (int)$request->param[$key];
        $clientId = $this->clientOf($tables[$key], $id);

        if( $clientId === null || $clientId === (int)( $permission['clientId'] ?? 0 ) || !isset($clients[$clientId]) ) {
            return null;
        }

        // Nur ansehen oder bearbeiten, andere Aktionen (z.B. löschen) nicht über den Wechsel hinweg mitnehmen
        $target = "$area/?". ( $request->action === 'edit' ? 'action=edit&' : '' ) ."$key=$id";

        $view = new View([
            'lang' => $this->app->lang,
            'param' => $this->app->param,
            'permission' => $permission
        ]);

        return Response::html($view->page('clientLink.php', [
            'names' => ['{client}' => $clients[$clientId], '{current}' => $clients[$permission['clientId'] ?? ''] ?? $this->app->lang['mdash']],
            'url' => C_BACKEND_URL .'changeClient/?'. http_build_query(['id' => $clientId, 'to' => $target])
        ]));
    }

    // Mandant eines Eintrags, der nicht im Papierkorb liegt. null = keiner
    private function clientOf(
        string $table,
        int $id
    ): ?int
    {
        try {
            $query = $this->app->pdo->prepare('SELECT `clientId` FROM `'. C_TABLEPREFIX . $table .'` WHERE `id` = :id AND `deleted` IS NULL');
            $query->execute([':id' => $id]);

            return (int)$query->fetch(PDO::FETCH_COLUMN) ?: null;
        } catch( PDOException $e ) {
            error_log('PDO error ClientLink: '. $e->getMessage());
            return null;
        }
    }
}
