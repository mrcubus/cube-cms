<?php

namespace Cube\Login;

use Cube\App;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\View\View;

/* Gemeinsames der Seiten ohne Anmeldung: Login, neues Passwort, E-Mail-Adresse bestätigen, Datenbank-Update */

// Ohne cbStatus.php gibt es weder Rechte noch eine Sprache in App, jede Seite lädt ihre Sprache selbst.
abstract class SignedOutPage
{
    protected array $lang = [];

    public function __construct(
        protected readonly App $app
    ) {}

    abstract public function handle(
        Request $request
    ): Response;

    // Sprache des Kontos, sonst aus der Adresse (?lang=de-DE), sonst die Standardsprache. Gibt es sie nicht, Englisch.
    protected function loadLanguage(
        Request $request,
        ?string $accountLanguage = null
    ): void
    {
        include_once C_BACKEND_PATH .'function/function.cbLanguageLoad.php';

        $this->lang = cbLanguageLoad($accountLanguage ?? $request->query('lang') ?? C_DEFAULTLANG);
    }

    protected function page(
        string $template,
        array $data,
        array $headers = []
    ): Response
    {
        $view = new View(['lang' => $this->lang, 'param' => $this->app->param]);

        return Response::html($view->dialog($template, $data), $headers);
    }
}
