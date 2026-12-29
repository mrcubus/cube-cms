<?php

namespace Cube\Login;

use Cube\App;
use Cube\Http\Request;
use Cube\Http\Response;
use PDOException;

/* Gemeinsames der Seiten, die ein Link aus einer E-Mail öffnet */

// Eingelöst wird ein Link erst mit dem Formular: Mailprogramme rufen Links für eine Vorschau schon vorher ab.
abstract class LinkPage extends SignedOutPage
{
    protected const TEMPLATE = '';
    protected const PATH = '';
    protected const TYPES = [];  # Arten von Links, die diese Seite einlöst (user_token.type)

    protected readonly LinkRepository $links;
    protected readonly FormToken $formToken;

    // Aus dem Link
    protected string $token = '';
    protected ?string $type = null;
    protected ?int $userId = null;
    protected ?array $account = null;  # LinkRepository::account()

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);
        $this->links = new LinkRepository($app->pdo, C_TABLEPREFIX);
        $this->formToken = new FormToken(static::PATH .'Token');
    }

    // E-Mail-Adresse, die das Formular zeigt, null = Mit diesem Konto gibt es nichts (mehr) zu tun
    abstract protected function email(): ?string;

    // Formular abgeschickt und geprüft
    abstract protected function submit(
        Request $request
    ): Response;

    public function handle(
        Request $request
    ): Response
    {
        $this->token = $request->query('token') ?? '';
        $this->readLink();
        $this->loadLanguage($request, $this->account['language'] ?? null);

        if( !$this->account || $this->email() === null ) {
            return $this->state('invalid');
        }

        if( !$request->isSubmitted() ) {
            return $this->form();
        }

        return $this->formToken->valid($request) ? $this->submit($request) : $this->form($this->lang['login']['expired']);
    }

    private function readLink(): void
    {
        include_once C_BACKEND_PATH .'function/function.cbUserTokenCheck.php';

        foreach( static::TYPES as $type )
        {
            $this->userId = cbUserTokenCheck($this->app->pdo, $this->token, $type);

            if( $this->userId !== null )
            {
                $this->type = $type;

                try {
                    $this->account = $this->links->account($this->userId);
                } catch( PDOException $e ) {
                    error_log('PDO error LinkPage readLink: '. $e->getMessage());
                }

                return;
            }
        }
    }

    protected function form(
        ?string $error = null
    ): Response
    {
        return $this->state('form', ['error' => $error, 'token' => $this->formToken->value()]);
    }

    // form = Formular, invalid = Link ungültig oder abgelaufen, done = erledigt
    protected function state(
        string $state,
        array $data = []
    ): Response
    {
        return $this->page(static::TEMPLATE, $data + [
            'state' => $state,
            'type' => $this->type,
            'email' => $this->account ? $this->email() : null,
            'action' => C_BACKEND_URL . static::PATH .'/?'. http_build_query(['token' => $this->token])
        ], [
            // Die Adresse enthält den Token: Sie darf nicht an andere Seiten gehen, z.B. für Schriftarten
            'Referrer-Policy: no-referrer'
        ]);
    }
}
