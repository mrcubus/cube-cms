<?php

namespace Cube\Login;

use Cube\Access\Access;
use Cube\Http\Response;
use PDO;
use PDOException;

/* Prüft bei jedem Aufruf, ob der Benutzer angemeldet ist und noch Zugang hat (eingebunden über cbStatus.php) */

final class SessionGuard
{
    private readonly LoginRepository $logins;
    private readonly LoginSession $session;

    // AJAX-Aufrufe (admin/ajax/) laden nur Teile einer Seite: Sie bekommen Status 401 statt einer Weiterleitung (Meldung siehe js/page/session.js)
    private readonly bool $isAjax;

    public function __construct(
        private readonly PDO $pdo
    )
    {
        $this->logins = new LoginRepository($pdo, C_TABLEPREFIX);
        $this->session = new LoginSession($this->logins);
        $this->isAjax = basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'ajax';
    }

    // Response = die Seite darf nicht angezeigt werden
    public function check(): SignedIn|Response
    {
        if( !$this->session->hasCookie() ) {
            return $this->denied();
        }

        // Anderer Browser oder andere Adresse: Die Session könnte gestohlen sein
        if( !$this->session->isSameBrowser() ) {
            $this->session->close();
            return $this->denied();
        }

        try {
            $account = $this->logins->account($_SESSION['sessionId'], $_SERVER['REMOTE_ADDR']);

            // Woanders angemeldet, gesperrt, abgelaufen oder gelöscht
            if( !$account ) {
                $this->session->close();
                return $this->denied();
            }

            $this->session->extend();

            $signedIn = $this->signedIn($account);

            return $signedIn instanceof SignedIn ? $this->forForm($signedIn) : $signedIn;
        } catch( PDOException $e ) {
            error_log('PDO error SessionGuard: '. $e->getMessage());
            return $this->failed();
        }
    }

    // Ein Formular gilt für den Mandanten, in dem es geöffnet wurde (Feld openClient, siehe js/page/client.js). Wurde inzwischen in einem
    // anderen Tab gewechselt, geht es vor dem Speichern dorthin zurück: So landet nichts im falschen Mandanten und keine Eingabe geht verloren.
    private function forForm(
        SignedIn $signedIn
    ): SignedIn|Response
    {
        $clientId = $_POST['openClient'] ?? null;
        $permission = $signedIn->permission;

        if( !is_string($clientId) || !ctype_digit($clientId) || (int)$clientId === (int)$permission['clientId'] ) {
            return $signedIn;
        }

        if( array_key_exists((int)$clientId, $permission['clients']) )
        {
            $this->logins->switchClient(new Access($permission), (int)$clientId, $_SESSION['sessionId'], $_SERVER['REMOTE_ADDR']);
            $account = $this->logins->account($_SESSION['sessionId'], $_SERVER['REMOTE_ADDR']);
            $signedIn = $account ? $this->signedIn($account) : $this->failed();

            if( $signedIn instanceof Response || (int)$signedIn->permission['clientId'] === (int)$clientId ) {
                return $signedIn;
            }
        }

        // Kein Zugang mehr zu diesem Mandanten: nicht im falschen speichern
        return $this->isAjax ? Response::error(403) : Response::redirect(C_BACKEND_URL .'dashboard/');
    }

    private function signedIn(
        array $account
    ): SignedIn|Response
    {
        include_once C_BACKEND_PATH .'function/function.cbLanguageLoad.php';

        // Gibt es die Sprache nicht mehr oder ist sie deaktiviert: Englisch
        $lang = cbLanguageLoad($account['htmlLang']);
        $permission = $this->permission($account);
        $twoFactorSetup = $this->mustSetUpTwoFactor($account['userId']);

        // Nicht lesbar: nicht weitermachen, sonst ließe sich die Pflicht umgehen
        if( !$permission || $twoFactorSetup === null ) {
            return $this->failed();
        }

        // Vorlagen und Vorschau lesen diese Angaben aus der Session
        $_SESSION['email'] = $account['email'];
        $_SESSION['name'] = cbHtml($this->name($account, $lang['nameFormat']));
        $_SESSION['previewKey'] = $account['previewKey'];
        $_SESSION['dateFormat'] = cbHtml($account['dateFormat'] ?? 'Y-m-d');
        $_SESSION['timeFormat'] = $account['timeFormat'] === '12h' ? '12h' : '24h';

        // Bis zur Einrichtung gibt es nur das Profil
        if( $twoFactorSetup && ( $this->isAjax || basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'profile.php' ) ) {
            return $this->toTwoFactorSetup();
        }

        return new SignedIn(
            $permission + ['twoFactorSetup' => $twoFactorSetup],
            $lang,
            $_SESSION['timeFormat'] === '12h' ? 'h:i a' : 'H:i'
        );
    }

    // Leer = nicht lesbar
    private function permission(
        array $account
    ): array
    {
        // Superadmins dürfen alles und brauchen keine einzelnen Rechte
        if( $account['type'] === 'superadmin' )
        {
            $clients = cbSortAlphabet($this->logins->allClients());

            return [
                'clients' => $clients,
                'ugcId' => $account['ugcId'],
                'userId' => $account['userId'],
                // Den zuletzt geöffneten Mandanten gibt es vielleicht nicht mehr
                'clientId' => isset($clients[$account['lastClient'] ?? '']) ? $account['lastClient'] : null,
                'type' => 'superadmin',
                'previewKey' => $account['previewKey']
            ];
        }

        include_once C_BACKEND_PATH .'function/function.cbPermission.php';
        $permission = cbPermission($this->pdo, $account['type'], 'backend', sessionId: $_SESSION['sessionId']);

        return $permission ? $permission + ['clients' => cbSortAlphabet($this->logins->clientsOf($account['userId']))] : [];
    }

    // Vor- und Nachname in der Reihenfolge der Sprache
    private function name(
        array $account,
        array $format
    ): string
    {
        $parts = array_map(fn(string $part) => (string)( $account[$part] ?? '' ), $format['structure']);

        return implode($format['divider'], array_filter($parts, fn(string $part) => $part !== ''));
    }

    // Zwei-Faktor-Anmeldung ist Pflicht, aber noch nicht eingerichtet? null = nicht lesbar
    private function mustSetUpTwoFactor(
        int $userId
    ): ?bool
    {
        include_once C_BACKEND_PATH .'function/function.cbTwoFactorPolicy.php';
        include_once C_BACKEND_PATH .'function/function.cbTwoFactorRead.php';

        $required = cbTwoFactorRequired($this->pdo, $userId);

        if( !$required ) {
            return $required;
        }

        $twoFactor = cbTwoFactorRead($this->pdo, $userId);

        return $twoFactor === null ? null : $twoFactor === false;
    }

    private function toTwoFactorSetup(): Response
    {
        if( $this->isAjax ) {
            return Response::error(401);
        }

        // Nach der Einrichtung geht es dorthin
        if( ( $_SERVER['REQUEST_METHOD'] ?? '' ) === 'GET' ) {
            $this->remember();
        }

        return Response::redirect(C_BACKEND_URL .'profile/');
    }

    private function denied(): Response
    {
        if( $this->isAjax ) {
            return Response::error(401);
        }

        // Nach dem Anmelden geht es dorthin
        $this->remember();

        return Response::redirect(C_BACKEND_URL);
    }

    // Keine Weiterleitung zur Anmeldung: Die leitet Angemeldete zurück zum Dashboard, es gäbe eine Endlosschleife
    private function failed(): Response
    {
        return Response::error(503, 'An error occurred. Please try again later.');
    }

    // Gewünschte Seite merken, nur Adressen auf diesem Server
    private function remember(): void
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';

        if( str_starts_with($uri, '/') && !str_starts_with($uri, '//') ) {
            $_SESSION['redirectTo'] = $uri;
        }
    }
}