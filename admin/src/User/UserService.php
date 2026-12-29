<?php

namespace Cube\User;

use Closure;
use Cube\Access\Access;
use PDOException;

/* Benutzer für die Maske laden und speichern, danach Mails verschicken */

final class UserService
{
    private readonly UserPolicy $policy;

    public function __construct(
        private readonly UserRepository $users,
        private readonly AccountRepository $repository,
        private readonly UserAccounts $accounts,
        private readonly Access $access,
        private readonly array $lang,
        private readonly Closure $notify  # Hinweis für die Seite des Benutzers: (ID, Erfolg?, Text)
    )
    {
        $this->policy = new UserPolicy($access);
    }

    // Maske mit den gespeicherten Angaben, null = neuer Benutzer. $groups sind alle sichtbaren Gruppen.
    public function form(
        ?User $user,
        array $groups
    ): UserForm
    {
        $options = $this->options($user, $groups);

        return $user ? UserForm::fromUser($user, $options) : UserForm::blank($options, $this->lang);
    }

    // Formular abgelaufen: nichts speichern, aber die Eingaben wieder anzeigen. Bei einem vorhandenen Benutzer nur das
    // Profil: Status, Typ, Gruppe und E-Mail-Adresse sollen nicht aus einem fremden Formular stammen können.
    public function expired(
        ?User $user,
        array $groups,
        array $post
    ): UserForm
    {
        $posted = UserForm::fromPost($post, $user, $this->options($user, $groups));
        $form = $user ? $this->form($user, $groups)->withProfile($posted->profile) : $posted;

        return $form->withErrors([$this->lang['login']['expired']]);
    }

    // Angaben prüfen und speichern, $user null = neuer Benutzer in der Gruppe.
    // Rückgabe: ID des gespeicherten Benutzers, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?User $user,
        int $groupId,
        array $groups,
        array $post
    ): int|UserForm
    {
        $form = UserForm::fromPost($post, $user, $this->options($user, $groups))->check($this->lang,
            fn(string $email) => $this->emailError($user, $email)
        );

        if( $form->errors ) {
            return $form;
        }

        try {
            return $user ? $this->update($user, $form) : $this->create($groupId, $form);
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

    // Einladung verschicken, dazu ein Hinweis auf der Seite des Benutzers
    public function invite(
        int $id,
        int $accountId,
        string $email
    ): void
    {
        $sent = $this->accounts->sendInvite($accountId);
        ( $this->notify )($id, $sent, sprintf($this->lang['user'][$sent ? 'inviteSent' : 'inviteFailed'], $email));
    }

    // Eine E-Mail-Adresse gibt es systemweit nur einmal. Gehört sie schon jemandem in einem anderen Mandanten oder ganz
    // ohne Mandant, wird dieses Konto verknüpft. Name und Profil bleiben dann, wie sie sind.
    private function create(
        int $groupId,
        UserForm $form
    ): int
    {
        [$id, $accountId, $verified] = $this->users->transaction(function() use ( $groupId, $form ): array
        {
            $account = $this->repository->find($form->email);

            if( $account ) {
                $this->repository->dropForeignEmailChange($account['id']);
            }

            $accountId = $account['id'] ?? $this->repository->insert($form->email, $form->profile);
            $id = $this->users->assign($accountId, $groupId, $form->assignment() + ['type' => $form->type], $this->access->ugcId());

            return [$id, $accountId, $account['verified'] ?? false];
        });

        // Wer noch kein Passwort hat, bekommt eine Einladung, sonst genügt ein Hinweis auf den neuen Mandanten
        if( $verified ) {
            $this->accounts->sendClientAdded($accountId);
        } else {
            $this->invite($id, $accountId, $form->email);
        }

        return $id;
    }

    private function update(
        User $user,
        UserForm $form
    ): int
    {
        $this->users->transaction(function() use ( $user, $form ): void
        {
            if( !$form->options->locked ) {
                $this->repository->save($user, $form);
            }

            // Die eigenen Rechte kann man nicht ändern
            $assignment = $this->policy->isOwn($user) ? [] : $form->assignment()
                + ( $form->groupId === null ? [] : ['groupId' => $form->groupId] )
                + ( $form->options->withType ? ['type' => $form->type] : [] );

            $this->users->updateAssignment($user->id, $assignment, $this->access->ugcId());
        });

        if( $form->sendNewPassword ) {
            $user->verified ? $this->accounts->sendPasswordLink($user->accountId) : $this->accounts->sendInvite($user->accountId);
        }

        // Die erste Einladung ging an die alte Adresse, deshalb gibt es eine neue
        if( $form->email !== null && !$user->verified ) {
            $this->invite($user->id, $user->accountId, $form->email);
        }

        elseif( $form->email !== null ) {
            $sent = $this->accounts->sendEmailConfirmation($user->accountId);
            ( $this->notify )($user->id, $sent, sprintf($this->lang['user'][$sent ? 'emailConfirmSent' : 'emailConfirmFailed'], $form->email));
        }

        return $user->id;
    }

    // Ist die Adresse noch frei? Rückgabe: Nummer der Meldung in $lang['user']['error'], null = ja
    private function emailError(
        ?User $user,
        string $email
    ): ?int
    {
        try
        {
            if( $user ) {
                return $this->repository->emailTaken($email) ? 17 : null;
            }

            // Jemand anderes hat sie als neue Adresse angegeben, aber noch nicht bestätigt
            if( $this->repository->emailPending($email) ) {
                return 11;
            }

            $account = $this->repository->find($email);

            return match( $account ? $this->users->assignmentState($account['id']) : null ) {
                null    => null,
                'trash' => 27,
                default => 11
            };
        } catch( PDOException $e ) {
            $this->log('email', $e);
            return 25;
        }
    }

    private function options(
        ?User $user,
        array $groups
    ): UserOptions
    {
        // Verschieben nur in Gruppen, in denen man auch anlegen darf. Die bisherige ist immer dabei, sonst wäre eine
        // andere vorausgewählt.
        $groups = $user === null ? [] : array_filter($groups,
            fn(int $id) => $id === $user->groupId || $this->policy->canCreate($id),
            ARRAY_FILTER_USE_KEY
        );

        return new UserOptions(
            $this->accounts->languages(),
            $groups,
            $this->policy->canSetType(),
            $user !== null && $this->accounts->isLocked($user->accountId),
            $user !== null && ( $this->policy->isOwn($user) || $user->accountId === $this->access->userId() )
        );
    }

    private function log(
        string $what,
        PDOException $e
    ): void
    {
        error_log("PDO error UserService {$what}: ". $e->getMessage());
    }
}
