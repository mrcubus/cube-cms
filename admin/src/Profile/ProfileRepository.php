<?php

namespace Cube\Profile;

use Cube\Database\Repository;
use Cube\User\AccountRepository;
use Cube\User\User;
use Cube\User\UserForm;
use PDO;

/* Eigenes Konto des angemeldeten Benutzers in der Datenbank */

// $user ist immer der angemeldete Benutzer aus find(), eine ID aus der Adresse oder einem Formular gibt es hier nicht.
final class ProfileRepository extends Repository
{
    public function find(
        int $ugcId  # Aktuelle Anmeldung (user_group_client.id)
    ): ?User
    {
        $row = $this->run("SELECT u.*, ugc.* FROM `{$this->prefix}user_group_client` AS ugc INNER JOIN `{$this->prefix}user` AS u ON u.`id` = ugc.`userId` WHERE ugc.`id` = :ugcId LIMIT 1", [':ugcId' => $ugcId])->fetch(PDO::FETCH_ASSOC);

        return $row ? User::fromRow($row) : null;
    }

    // Angaben, neue E-Mail-Adresse und neues Passwort zusammen speichern
    public function save(
        User $user,
        UserForm $form,
        ?string $passwordHash  # null = Passwort bleibt
    ): void
    {
        $this->transaction(function() use ( $user, $form, $passwordHash ): void
        {
            $columns = $form->profile;

            // Die neue Adresse gilt erst, wenn sie bestätigt ist
            if( $form->email !== null || $form->removePendingEmail ) {
                $columns['emailPending'] = $form->email;
            }

            if( $passwordHash !== null ) {
                $columns['password'] = $passwordHash;
            }

            [$set, $params] = $this->set($columns);
            $changed = $passwordHash === null ? '' : ", `passwordLastUpdate` = NOW()";
            $this->run("UPDATE `{$this->prefix}user` SET {$set}{$changed} WHERE `id` = :accountId", $params + [':accountId' => $user->accountId]);

            // Änderung abgebrochen: Link zum Bestätigen ungültig machen
            if( $form->email === null && $form->removePendingEmail ) {
                $this->deleteTokens($user, ['emailConfirm']);
            }

            if( $passwordHash !== null ) {
                $this->lockOutOthers($user, $form->email !== null);
            }

            $this->run("UPDATE `{$this->prefix}user_group_client` SET `lastAction` = NOW(), `changed` = NOW(), `changedBy` = :changedBy WHERE `id` = :id", [
                ':changedBy' => $user->id,
                ':id' => $user->id
            ]);
        });
    }

    // Neues Passwort: Wer das alte kannte oder noch einen Link hat, soll keinen Zugriff mehr haben
    private function lockOutOthers(
        User $user,
        bool $newEmail
    ): void
    {
        $this->deleteTokens($user, ['passwordReset', 'invite']);

        $dropped = ( new AccountRepository($this->pdo, $this->prefix) )->dropOwnEmailChange($user->accountId);

        // Eine gerade eingegebene Adresse bleibt vorgemerkt, sie erhält danach einen neuen Link
        if( $dropped && !$newEmail ) {
            $this->run("UPDATE `{$this->prefix}user` SET `emailPending` = NULL WHERE `id` = :accountId", [':accountId' => $user->accountId]);
        }

        // Anmeldungen in anderen Mandanten beenden. Die aktuelle bleibt, pro Zuordnung gibt es immer nur eine.
        $this->run("UPDATE `{$this->prefix}user_group_client` SET `session` = NULL WHERE `userId` = :accountId AND `id` != :id", [
            ':accountId' => $user->accountId,
            ':id' => $user->id
        ]);
    }

    private function deleteTokens(
        User $user,
        array $types
    ): void
    {
        $placeholders = implode(', ', array_fill(0, count($types), '?'));

        $this->run("DELETE FROM `{$this->prefix}user_token` WHERE `userId` = ? AND `type` IN ({$placeholders})", [$user->accountId, ...$types]);
    }
}