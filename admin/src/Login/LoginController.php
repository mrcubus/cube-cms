<?php

namespace Cube\Login;

use Cube\App;
use Cube\Http\Csrf;
use Cube\Http\Request;
use Cube\Http\Response;
use PDOException;

/* Anmelden, Code der Zwei-Faktor-Anmeldung und Abmelden (Startseite des Backends) */

final class LoginController extends SignedOutPage
{
    private readonly LoginRepository $logins;
    private readonly LoginSession $session;
    private readonly PendingLogin $pending;
    private readonly FormToken $token;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);
        $this->logins = new LoginRepository($app->pdo, C_TABLEPREFIX);
        $this->session = new LoginSession($this->logins);
        $this->pending = new PendingLogin($this->logins);
        $this->token = new FormToken('loginToken');
    }

    public function handle(
        Request $request
    ): Response
    {
        $this->loadLanguage($request);
        $ugcId = $this->session->ugcId();
        $message = null;

        // Nur mit gültigem Hash (siehe cbNavMain), sonst könnten fremde Seiten jemanden abmelden
        if( $request->post('action') === 'logout' && $ugcId !== null && ( new Csrf('index', $ugcId) )->valid($request, 'logout') ) {
            $this->session->close();
            $ugcId = null;
            $message = $this->lang['login']['loggedOut'];
        }

        // Auch wer angemeldet ist, kann sich neu anmelden
        if( $request->isSubmitted() ) {
            return $this->signIn($request, $ugcId);
        }

        $pending = $this->pending->current();

        if( $ugcId !== null && !$pending ) {
            return Response::redirect(C_BACKEND_URL .'dashboard/');
        }

        if( $request->post('submitCode') !== null || $request->post('cancelCode') !== null ) {
            return $this->code($request, $pending);
        }

        return $pending ? $this->codeForm() : $this->loginForm($message);
    }

    // Formular mit E-Mail-Adresse und Passwort
    private function signIn(
        Request $request,
        ?int $ugcId  # Wer schon angemeldet ist
    ): Response
    {
        // Ein früherer Zwischenstand gilt nicht mehr
        $this->pending->cancel();

        $email = $request->text('email');
        $clientId = $request->text('clientId');
        $again = fn(string $message) => $this->loginForm($message, $email, $clientId);

        if( !$this->token->valid($request) ) {
            return $again($this->lang['login']['expired']);
        }

        $throttle = new LoginThrottle($this->app->pdo, C_TABLEPREFIX);
        $login = $throttle->isLocked($email)
            ? null
            : ( new Authenticator($this->logins) )->check($email, $request->text('password'), $this->asksClient() ? $clientId : '');

        if( !$login ) {
            return $again($this->lang['login']['error']);
        }

        $throttle->succeeded($email);
        $twoFactor = $this->twoFactor($login->userId);

        // Eingeschaltet: zuerst den Code abfragen
        if( is_array($twoFactor) )
        {
            // Neue Session-ID, außer es ist noch jemand angemeldet (deren Anmeldung hängt an der ID)
            if( $ugcId === null ) {
                session_regenerate_id(true);
            }

            $this->pending->start($login);
            return Response::redirect(C_BACKEND_URL);
        }

        // null = nicht lesbar, dann auch nicht anmelden
        $destination = $twoFactor === false ? $this->session->open($login) : null;

        return $destination === null ? $again($this->lang['login']['error']) : Response::redirect($destination);
    }

    // Formular mit dem Code
    private function code(
        Request $request,
        ?Login $pending
    ): Response
    {
        if( !$pending ) {
            return $this->loginForm($this->lang['twoFactor']['error']['expired']);
        }

        if( !$this->token->valid($request) ) {
            return $this->codeForm($this->lang['login']['expired']);
        }

        if( $request->post('cancelCode') !== null ) {
            $this->pending->cancel();
            return Response::redirect(C_BACKEND_URL);
        }

        $twoFactor = $this->twoFactor($pending->userId);

        // Inzwischen ausgeschaltet oder zurückgesetzt: von vorn
        if( $twoFactor === false ) {
            $this->pending->cancel();
            return $this->loginForm($this->lang['twoFactor']['error']['expired']);
        }

        if( $twoFactor === null ) {
            return $this->codeForm($this->lang['user']['error'][25]);
        }

        include_once C_BACKEND_PATH .'function/function.cbTwoFactorCheck.php';
        $error = cbTwoFactorCheck($this->app->pdo, $this->lang, $twoFactor, $request->post('code'));

        if( $error !== null ) {
            return $this->codeForm($error);
        }

        $this->pending->cancel();
        $destination = $this->session->open($pending);

        return $destination === null ? $this->loginForm($this->lang['login']['error']) : Response::redirect($destination);
    }

    private function twoFactor(
        int $userId
    ): array|false|null
    {
        include_once C_BACKEND_PATH .'function/function.cbTwoFactorRead.php';

        return cbTwoFactorRead($this->app->pdo, $userId);
    }

    // Die Mandanten-ID wird nur abgefragt, wenn es mehrere gibt
    private function asksClient(): bool
    {
        try {
            return $this->logins->countClients() > 1;
        } catch( PDOException $e ) {
            error_log('PDO error LoginController asksClient: '. $e->getMessage());
            return false;
        }
    }

    private function loginForm(
        ?string $message,
        string $email = '',
        string $clientId = ''
    ): Response
    {
        return $this->page('login.php', [
            'message' => $message,
            'email' => $email,
            'clientId' => $clientId,
            'asksClient' => $this->asksClient(),
            'token' => $this->token->value()
        ]);
    }

    private function codeForm(
        ?string $message = null
    ): Response
    {
        return $this->page('loginCode.php', ['message' => $message, 'token' => $this->token->value()]);
    }
}
