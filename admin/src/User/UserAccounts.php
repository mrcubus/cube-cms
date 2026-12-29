<?php

namespace Cube\User;

use PDO;

/* Mails, Sperre und Zwei-Faktor-Anmeldung eines Kontos */

// Diese Funktionen nutzen auch andere Bereiche (Profil, Superadmins, Anmeldung), deshalb liegen sie in admin/function.
// $accountId ist immer user.id. Fehler protokollieren die Funktionen selbst.
final class UserAccounts
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly array $permission  # Zugriffsrechte aus cbPermission()
    ) {}

    // Gehört das Konto auch zu einem anderen Mandanten? Dann bleiben Profil und E-Mail-Adresse, wie sie sind.
    public function isLocked(
        int $accountId
    ): bool
    {
        $this->load('cbUserAccountLocked');

        return cbUserAccountLocked($this->pdo, $this->permission, $accountId);
    }

    // [ID => Name] der Sprachen des Backends, leer = nicht lesbar
    public function languages(): array
    {
        $this->load('cbLanguages');

        return cbLanguages($this->pdo) ?? [];
    }

    // Ist das aktuelle Passwort richtig? Rückgabe: Fehlermeldung, null = ja. Zählt mit und sperrt nach zu vielen Versuchen.
    public function passwordError(
        int $accountId,
        ?string $password,
        array $lang
    ): ?string
    {
        $this->load('cbPasswordCurrentCheck');

        return cbPasswordCurrentCheck($this->pdo, $lang, $accountId, $password);
    }

    // Erfüllt ein neues Passwort die Regeln? Rückgabe: Fehlermeldung, null = ja
    public function newPasswordError(
        ?string $password,
        ?string $repeat,
        array $lang
    ): ?string
    {
        $this->load('cbPasswordRules');

        return cbPasswordRules($lang, $password, $repeat);
    }

    // Einladung mit einem Link für das erste Passwort. Rückgabe wie bei allen Mails: Wurde sie verschickt?
    public function sendInvite(
        int $accountId,
        bool $asSuperadmin = false  # Superadmins gehören zu keinem Mandanten
    ): bool
    {
        $this->load('cbUserInviteSend');

        return cbUserInviteSend($this->pdo, $accountId, $asSuperadmin ? null : (int)$this->permission['clientId'], (int)$this->permission['ugcId']);
    }

    // Link für ein neues Passwort
    public function sendPasswordLink(
        int $accountId
    ): bool
    {
        $this->load('cbPasswordResetSend');

        return cbPasswordResetSend($this->pdo, $accountId, (int)$this->permission['ugcId']);
    }

    // Link an die neue E-Mail-Adresse, der sie bestätigt
    public function sendEmailConfirmation(
        int $accountId
    ): bool
    {
        $this->load('cbEmailConfirmSend');

        return cbEmailConfirmSend($this->pdo, $accountId, (int)$this->permission['ugcId']);
    }

    // Hinweis an ein vorhandenes Konto, dass es jetzt auch zu diesem Mandanten gehört
    public function sendClientAdded(
        int $accountId
    ): bool
    {
        $this->load('cbUserMailSend');

        return cbUserMailSend($this->pdo, $accountId, 'clientAdded', C_BACKEND_URL, null, (int)$this->permission['clientId']);
    }

    public function canResetTwoFactor(
        int $accountId
    ): bool
    {
        $this->load('cbTwoFactorResetAllowed');

        return cbTwoFactorResetAllowed($this->pdo, $this->permission, $accountId);
    }

    public function resetTwoFactor(
        int $accountId
    ): bool
    {
        $this->load('cbTwoFactorSave');

        return cbTwoFactorDisable($this->pdo, $accountId, 'reset');
    }

    private function load(
        string $function
    ): void
    {
        require_once __DIR__ ."/../../function/function.$function.php";
    }
}
