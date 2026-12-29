<?php

namespace Cube\Superadmin;

use Closure;
use Cube\Access\Access;
use Cube\User\AccountRepository;
use Cube\User\User;
use Cube\User\UserAccounts;
use Cube\User\UserForm;
use Cube\User\UserOptions;
use PDOException;

/* Superadmins für die Maske laden und speichern, danach Mails verschicken */

// Die Maske ist dieselbe wie bei Benutzern (UserForm), nur ohne Gruppe und Typ.
final class SuperadminService
{
    public function __construct(
        private readonly SuperadminRepository $superadmins,
        private readonly AccountRepository $accounts,
        private readonly UserAccounts $mails,
        private readonly Access $access,
        private readonly array $lang,
        private readonly Closure $notify  # Hinweis für die Seite des Superadmins: (ID, Erfolg?, Text)
    ) {}

    // Maske mit den gespeicherten Angaben, null = neuer Superadmin
    public function form(
        ?User $user
    ): UserForm
    {
        return $user ? UserForm::fromUser($user, $this->options()) : UserForm::blank($this->options(), $this->lang);
    }

    // Formular abgelaufen: nichts speichern, aber die Eingaben wieder anzeigen. Bei einem vorhandenen Superadmin nur das
    // Profil: Status, Frist und E-Mail-Adresse sollen nicht aus einem fremden Formular stammen können.
    public function expired(
        ?User $user,
        array $post
    ): UserForm
    {
        $posted = UserForm::fromPost($post, $user, $this->options());
        $form = $user ? $this->form($user)->withProfile($posted->profile) : $posted;

        return $form->withErrors([$this->lang['login']['expired']]);
    }

    // Angaben prüfen und speichern, $user null = neuer Superadmin.
    // Rückgabe: ID des gespeicherten Superadmins, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?User $user,
        array $post
    ): int|UserForm
    {
        $form = UserForm::fromPost($post, $user, $this->options())->check($this->lang,
            fn(string $email) => $this->emailError($user, $email)
        );

        if( $form->errors ) {
            return $form;
        }

        try {
            return $user ? $this->update($user, $form) : $this->create($form);
        } catch( PDOException $e )
        {
            // Doppelte E-Mail-Adresse, z.B. gleichzeitig angelegt
            if( ( $e->errorInfo[1] ?? null ) == 1062 ) {
                return $form->withErrors([$this->lang['user']['error'][$user ? 17 : 11]]);
            }

            $this->log('save', $e);
            return $form->withErrors([$this->lang['user']['error'][25]]);
        }
    }

    // Einladung verschicken, dazu ein Hinweis auf der Seite des Superadmins
    public function invite(
        int $id,
        int $accountId,
        string $email
    ): void
    {
        $this->notify($id, $this->mails->sendInvite($accountId, true), 'invite', $email);
    }

    private function create(
        UserForm $form
    ): int
    {
        [$id, $accountId] = $this->superadmins->transaction(function() use ( $form ): array
        {
            $accountId = $this->accounts->insert($form->email, $form->profile);

            return [$this->superadmins->assign($accountId, $form->assignment(), $this->access->ugcId()), $accountId];
        });

        $this->invite($id, $accountId, $form->email);

        return $id;
    }

    private function update(
        User $user,
        UserForm $form
    ): int
    {
        $this->superadmins->transaction(function() use ( $user, $form ): void
        {
            $this->accounts->save($user, $form, $form->assignment() !== $this->form($user)->assignment());
            $this->superadmins->updateAssignment($user->id, $form->assignment(), $this->access->ugcId());
        });

        // Noch kein Passwort: Eine Einladung an die neue oder bisherige Adresse genügt
        if( !$user->verified && ( $form->email !== null || $form->sendNewPassword ) ) {
            $this->invite($user->id, $user->accountId, $form->email ?? $user->email);
            return $user->id;
        }

        if( $form->sendNewPassword ) {
            $this->notify($user->id, $this->mails->sendPasswordLink($user->accountId), 'passwordReset', $user->email);
        }

        if( $form->email !== null ) {
            $this->notify($user->id, $this->mails->sendEmailConfirmation($user->accountId), 'emailConfirm', $form->email);
        }

        return $user->id;
    }

    // $mail: Anfang des Textes in $lang['user'], dazu kommt "Sent" oder "Failed"
    private function notify(
        int $id,
        bool $sent,
        string $mail,
        string $email
    ): void
    {
        ( $this->notify )($id, $sent, sprintf($this->lang['user'][$mail . ( $sent ? 'Sent' : 'Failed' )], $email));
    }

    // Ist die Adresse noch frei? Rückgabe: Nummer der Meldung in $lang['user']['error'], null = ja
    private function emailError(
        ?User $user,
        string $email
    ): ?int
    {
        try {
            return $this->accounts->emailTaken($email, $user?->accountId) ? ( $user ? 17 : 11 ) : null;
        } catch( PDOException $e ) {
            $this->log('email', $e);
            return 25;
        }
    }

    private function options(): UserOptions
    {
        return new UserOptions($this->mails->languages(), [], false, false, false);
    }

    private function log(
        string $what,
        PDOException $e
    ): void
    {
        error_log("PDO error SuperadminService {$what}: ". $e->getMessage());
    }
}
