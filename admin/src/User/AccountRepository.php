<?php

namespace Cube\User;

use Cube\Database\Repository;
use PDO;

/* Konten in der Datenbank (Tabelle user), unabhängig vom Mandanten. Genutzt für Benutzer und Superadmins. */

// Eine E-Mail-Adresse gibt es systemweit nur einmal. Zu welchen Mandanten ein Konto gehört, steht in UserRepository.
final class AccountRepository extends Repository
{
    // Konto mit dieser E-Mail-Adresse: ['id' => ..., 'verified' => ...], null = keines
    public function find(
        string $email
    ): ?array
    {
        $row = $this->run("SELECT `id`, `verified` FROM `{$this->prefix}user` WHERE `email` = :email LIMIT 1", [':email' => $email])->fetch(PDO::FETCH_ASSOC);

        return $row ? ['id' => (int)$row['id'], 'verified' => $row['verified'] == 1] : null;
    }

    // Will jemand seine E-Mail-Adresse auf diese ändern? $exceptId (user.id) zählt nicht mit.
    public function emailPending(
        string $email,
        ?int $exceptId = null
    ): bool
    {
        return (bool)$this->run("SELECT `id` FROM `{$this->prefix}user` WHERE `emailPending` = :email AND `id` != :exceptId LIMIT 1", [
            ':email' => $email,
            ':exceptId' => $exceptId ?? 0
        ])->fetchColumn();
    }

    // Gehört die E-Mail-Adresse schon jemandem oder ist sie vorgemerkt?
    public function emailTaken(
        string $email,
        ?int $exceptId = null
    ): bool
    {
        $account = $this->find($email);

        return ( $account && $account['id'] !== $exceptId ) || $this->emailPending($email, $exceptId);
    }

    // Neues Konto ohne Passwort. Rückgabe: seine ID. Das leere Passwort muss dabeistehen: Die Spalte hat keinen Vorgabewert,
    // im strengen SQL-Modus schlägt das Anlegen sonst fehl. Anmelden kann sich damit niemand.
    public function insert(
        string $email,
        array $profile
    ): int
    {
        [$set, $params] = $this->set($profile + ['email' => $email, 'previewKey' => bin2hex(random_bytes(50))]);
        $this->run("INSERT INTO `{$this->prefix}user` SET {$set}, `password` = '', `verified` = NULL, `version` = 1", $params);

        return (int)$this->pdo->lastInsertId();
    }

    // Profil und E-Mail-Adresse aus der Maske speichern. Die Version steigt nur, wenn sich etwas geändert hat, $changed
    // steht für Änderungen außerhalb des Kontos. Läuft in der Transaktion des Aufrufers.
    public function save(
        User $user,
        UserForm $form,
        bool $changed = false
    ): void
    {
        $cancel = $form->email === null && $form->removePendingEmail;

        // Eine bestätigte Adresse gilt weiter, bis auch die neue bestätigt ist
        $email = match( true ) {
            $form->email !== null => [$user->verified ? 'emailPending' : 'email' => $form->email],
            $cancel               => ['emailPending' => null],
            default               => []
        };

        [$set, $params] = $this->set($form->profile + $email);
        $this->run("UPDATE `{$this->prefix}user` SET {$set} WHERE `id` = :accountId", $params + [':accountId' => $user->accountId]);

        if( $changed || $email || $user->differsFrom($form->profile) ) {
            $this->raiseVersion($user->accountId);
        }

        // Links zum Bestätigen der verworfenen Adresse ungültig machen
        if( $cancel ) {
            $this->run("DELETE FROM `{$this->prefix}user_token` WHERE `userId` = :accountId AND `type` = 'emailConfirm'", [':accountId' => $user->accountId]);
        }
    }

    // Früher angelegte Superadmins haben noch keine Version
    public function raiseVersion(
        int $accountId
    ): void
    {
        $this->run("UPDATE `{$this->prefix}user` SET `version` = COALESCE(`version`, 0)+1 WHERE `id` = :accountId", [':accountId' => $accountId]);
    }

    // Offene Änderung der E-Mail-Adresse verwerfen, die jemand anderes angestoßen hat, z.B. der Admin eines anderen
    // Mandanten. Er könnte das Konto sonst nach der Verknüpfung über seine vorgemerkte Adresse übernehmen.
    public function dropForeignEmailChange(
        int $accountId
    ): void
    {
        $dropped = $this->run("DELETE FROM `{$this->prefix}user_token` WHERE `userId` = :accountId AND `type` = 'emailConfirm' AND `createdBy` IS NOT NULL AND `createdBy` NOT IN ( SELECT `id` FROM `{$this->prefix}user_group_client` WHERE `userId` = :ownId )", [
            ':accountId' => $accountId,
            ':ownId' => $accountId
        ])->rowCount();

        if( $dropped > 0 ) {
            $this->run("UPDATE `{$this->prefix}user` SET `emailPending` = NULL WHERE `id` = :accountId", [':accountId' => $accountId]);
        }
    }

    // Mit einem neuen Passwort: Links zum Bestätigen einer Adresse löschen, wenn die Änderung über das Konto selbst angestoßen
    // wurde. Ein Fremder könnte das Konto sonst über seine vorgemerkte Adresse übernehmen. Änderungen durch einen Administrator bleiben.
    // Rückgabe: Gab es solche? Die vorgemerkte Adresse selbst entfernt dann der Aufrufer.
    public function dropOwnEmailChange(
        int $accountId
    ): bool
    {
        return $this->run("DELETE FROM `{$this->prefix}user_token` WHERE `userId` = :accountId AND `type` = 'emailConfirm' AND ( `createdBy` IS NULL OR `createdBy` IN ( SELECT `id` FROM `{$this->prefix}user_group_client` WHERE `userId` = :ownId ) )", [
            ':accountId' => $accountId,
            ':ownId' => $accountId
        ])->rowCount() > 0;
    }

    // Konten löschen, die zu keinem Mandanten (mehr) gehören, auch in keinem Papierkorb
    public function deleteOrphans(
        array $accountIds
    ): void
    {
        require_once __DIR__ .'/../../function/function.cbUserDeleteOrphans.php';

        cbUserDeleteOrphans($this->pdo, $accountIds);
    }
}
