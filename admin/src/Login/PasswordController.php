<?php

namespace Cube\Login;

use Cube\Http\Request;
use Cube\Http\Response;
use PDOException;

/* Neues Passwort über einen Link aus der E-Mail setzen (Passwort vergessen oder Einladung) */

// Beide Links setzen das Passwort und bestätigen die E-Mail-Adresse, sie unterscheiden sich nur in den Texten.
final class PasswordController extends LinkPage
{
    protected const TEMPLATE = 'password.php';
    protected const PATH = 'password';
    protected const TYPES = ['passwordReset', 'invite'];

    protected function email(): ?string
    {
        return (string)$this->account['email'];
    }

    protected function submit(
        Request $request
    ): Response
    {
        include_once C_BACKEND_PATH .'function/function.cbPasswordRules.php';

        $password = $request->text('password');
        $error = cbPasswordRules($this->lang, $password, $request->text('passwordRepeat'));

        if( $error !== null ) {
            return $this->form($error);
        }

        try {
            $saved = $this->links->setPassword($this->userId, $this->token, $this->type, password_hash($password, PASSWORD_DEFAULT));
        } catch( PDOException $e ) {
            error_log('PDO error PasswordController submit: '. $e->getMessage());
            return $this->form($this->lang['user']['error'][25]);
        }

        if( !$saved ) {
            return $this->state('invalid');
        }

        ( new LoginThrottle($this->app->pdo, C_TABLEPREFIX) )->unlock($this->email());
        $this->formToken->forget();

        return $this->state('done', ['canSignIn' => $this->type === 'invite' && $this->canSignIn()]);
    }

    protected function form(
        ?string $error = null
    ): Response
    {
        include_once C_BACKEND_PATH .'function/function.cbPasswordCriteriaList.php';

        return parent::form($error);
    }

    // Eine Einladung ändert den Status des Benutzers nicht, vielleicht muss ihn ein Administrator erst freischalten
    private function canSignIn(): bool
    {
        try {
            return ( new LoginRepository($this->app->pdo, C_TABLEPREFIX) )->assignments($this->email()) !== [];
        } catch( PDOException $e ) {
            error_log('PDO error PasswordController canSignIn: '. $e->getMessage());
            return false;
        }
    }
}
