<?php

namespace Cube\Profile;

use Closure;
use Cube\User\AccountRepository;
use Cube\User\User;
use Cube\User\UserAccounts;
use Cube\User\UserForm;
use Cube\User\UserOptions;
use PDOException;

/* Eigenes Profil für die Maske laden, prüfen und speichern, danach Mails verschicken */

// Die Maske ist dieselbe wie bei Benutzern (UserForm), dazu kommt hier das Passwort. Passwörter stehen nie in der Maske.
final class ProfileService
{
    public function __construct(
        private readonly ProfileRepository $profiles,
        private readonly AccountRepository $repository,
        private readonly UserAccounts $accounts,
        private readonly array $lang,
        private readonly Closure $notify  # Hinweis für das Profil: (Erfolg?, Text)
    ) {}

    // Maske mit den gespeicherten Angaben
    public function form(
        User $user
    ): UserForm
    {
        return UserForm::fromUser($user, $this->options());
    }

    // Formular abgelaufen: nichts speichern, aber die Angaben wieder anzeigen. E-Mail-Adresse und Passwort muss man neu
    // eingeben, sie sollen nicht aus einem fremden Formular stammen können.
    public function expired(
        User $user,
        array $post
    ): UserForm
    {
        return $this->form($user)
            ->withProfile(UserForm::fromPost($post, $user, $this->options())->profile)
            ->withErrors([$this->lang['login']['expired']]);
    }

    // Rückgabe: null = gespeichert, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        User $user,
        array $post
    ): ?UserForm
    {
        $form = UserForm::fromPost($post, $user, $this->options())->check($this->lang,
            fn(string $email) => $this->emailError($user, $email)
        );

        $text = fn(string $key) => is_string($post[$key] ?? null) && $post[$key] !== '' ? $post[$key] : null;
        $password = $text('passwordNew');
        $repeat = $text('passwordNewRepeat');
        $errors = $form->errors;

        // Mit der E-Mail-Adresse meldet man sich an und erhält Passwort-Links: Ohne das aktuelle Passwort könnte jemand mit
        // Zugriff auf eine offene Sitzung das Konto übernehmen
        if( $form->email !== null || $form->emailRepeat !== null ) {
            $errors[] = $this->accounts->passwordError($user->accountId, $text('emailPassword'), $this->lang);
        }

        if( $password !== null || $repeat !== null ) {
            $errors[] = $this->accounts->passwordError($user->accountId, $text('passwordCurrent'), $this->lang);
            $errors[] = $this->accounts->newPasswordError($password, $repeat, $this->lang);
        }

        // Dieselbe Meldung nicht doppelt, z.B. wenn beide Male das aktuelle Passwort falsch ist
        $errors = array_values(array_unique(array_filter($errors, fn(?string $error) => $error !== null)));

        if( $errors ) {
            return $form->withErrors($errors);
        }

        try {
            $this->profiles->save($user, $form, $password === null ? null : password_hash($password, PASSWORD_DEFAULT));
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withErrors([$this->lang['user']['error'][25]]);
        }

        if( $password !== null ) {
            ( $this->notify )(true, $this->lang['user']['passwordChanged']);
        }

        if( $form->email !== null ) {
            $sent = $this->accounts->sendEmailConfirmation($user->accountId);
            ( $this->notify )($sent, sprintf($this->lang['user'][$sent ? 'emailConfirmSent' : 'emailConfirmFailed'], $form->email));
        }

        return null;
    }

    // Kommt die neue Adresse in Frage? Rückgabe: Nummer der Meldung in $lang['user']['error'], null = ja
    private function emailError(
        User $user,
        string $email
    ): ?int
    {
        if( strcasecmp($email, $user->email) === 0 ) {
            return 29;
        }

        try {
            return $this->repository->emailTaken($email, $user->accountId) ? 17 : null;
        } catch( PDOException $e ) {
            $this->log('email', $e);
            return 25;
        }
    }

    // Anders als in der Benutzerverwaltung ist am eigenen Konto nichts gesperrt
    private function options(): UserOptions
    {
        return new UserOptions($this->accounts->languages(), [], false, false, false);
    }

    private function log(
        string $what,
        PDOException $e
    ): void
    {
        error_log("PDO error ProfileService {$what}: ". $e->getMessage());
    }
}