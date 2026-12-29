<?php

namespace Cube\Dashboard;

use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;

/* Dashboard: Startseite nach der Anmeldung */

// Hierher führen auch alle Seiten, die es nicht gibt oder die der Benutzer nicht sehen darf. Deshalb nie weiterleiten.
final class DashboardController extends AreaController
{
    protected const ZONE = 'dashboard';
    protected const AREA = 'dashboard';
    protected const SEARCHABLE = false;

    public function handle(
        Request $request
    ): Response
    {
        $pdo = $this->app->pdo;
        $permission = $this->app->permission;

        // Superadmins haben keinen Zugriff auf Beiträge, für sie ist die Liste leer
        $containers = $this->attempt('containers', fn() => PostList::containers($pdo, $permission), []);

        $approvals = new ApprovalInbox($pdo, C_TABLEPREFIX, $permission, $containers);
        $posts = new PostDates($pdo, C_TABLEPREFIX, $permission, $containers);

        // Nur Listen mit Einträgen, die Vorlage zeigt für jede eine Karte
        $lists = array_filter($this->attempt('open', fn() => $approvals->open($this->lang), []) + [
            'checkouts' => $this->attempt('checkouts', fn() => $approvals->checkouts(), []),
            'decided' => $this->attempt('decided', fn() => $approvals->recent(), []),
            'recent' => $this->attempt('recent', fn() => $posts->recent(), []),
            'upcoming' => $this->attempt('upcoming', fn() => $posts->upcoming(), [])
        ]);

        include_once C_BACKEND_PATH .'function/function.cbWorkflowBadge.php';

        return $this->page('dashboard.php', ['lists' => $lists]);
    }

    protected function navigation(): array
    {
        return ['navMain' => 'dashboard'];
    }
}
