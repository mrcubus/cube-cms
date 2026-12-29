<?php

namespace Cube\Login;

use Cube\Http\Request;
use Cube\Http\Response;
use PDOException;

/* Geänderte E-Mail-Adresse über einen Link aus der E-Mail bestätigen */

final class EmailConfirmController extends LinkPage
{
    protected const TEMPLATE = 'emailConfirm.php';
    protected const PATH = 'emailConfirm';
    protected const TYPES = ['emailConfirm'];

    // null = Die Änderung wurde abgebrochen
    protected function email(): ?string
    {
        return $this->account['emailPending'];
    }

    protected function submit(
        Request $request
    ): Response
    {
        try {
            $previous = $this->links->confirmEmail($this->userId, $this->token);
        } catch( PDOException $e )
        {
            // Inzwischen bei einem anderen Konto eingetragen
            if( ( $e->errorInfo[1] ?? null ) === 1062 ) {
                return $this->taken();
            }

            error_log('PDO error EmailConfirmController submit: '. $e->getMessage());
            return $this->form($this->lang['user']['error'][25]);
        }

        if( $previous === null ) {
            return $this->state('invalid');
        }

        // Nachricht an die bisherige Adresse, damit ihr Besitzer eine Änderung durch Fremde bemerkt. Auch wenn der Versand
        // scheitert, bleibt die neue Adresse gültig (cbMailSend protokolliert den Fehler).
        if( $previous !== '' && strcasecmp($previous, $this->email()) !== 0 ) {
            include_once C_BACKEND_PATH .'function/function.cbUserMailSend.php';
            cbUserMailSend($this->app->pdo, $this->userId, 'emailChanged', toEmail: $previous);
        }

        $this->formToken->forget();

        return $this->state('done');
    }

    private function taken(): Response
    {
        try {
            $this->links->cancelEmailChange($this->userId);
        } catch( PDOException $e ) {
            error_log('PDO error EmailConfirmController taken: '. $e->getMessage());
        }

        $this->formToken->forget();

        return $this->state('taken');
    }
}
