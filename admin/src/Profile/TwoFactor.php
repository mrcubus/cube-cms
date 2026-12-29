<?php

namespace Cube\Profile;

use PDO;

/* Zwei-Faktor-Anmeldung des eigenen Kontos: einrichten, neue Notfall-Codes, ausschalten */

// Einrichten: Passwort eingeben (start), Schlüssel in die App übernehmen, mit einem Code bestätigen (confirm). Bis dahin
// steht der Schlüssel nur verschlüsselt in der Session. Dieselben Funktionen in admin/function nutzt die Anmeldung.
// Fehler sind Texte für die Seite, null = alles in Ordnung.
final class TwoFactor
{
    private const SESSION = 'twoFactorSetup';
    private const SETUP_SECONDS = 900;

    public readonly array|false|null $status;  # Eintrag aus user_totp, false = ausgeschaltet, null = nicht lesbar
    public readonly bool $required;            # Vorgeschrieben, lässt sich also nicht ausschalten

    public function __construct(
        private readonly PDO $pdo,
        private readonly array $lang,
        private readonly int $accountId,
        private readonly int $ugcId
    )
    {
        foreach( ['cbTwoFactorRead', 'cbTwoFactorPolicy', 'cbTwoFactorSave', 'cbTwoFactorCheck', 'cbPasswordCurrentCheck', 'cbTotp', 'cbTotpEncrypt'] as $function ) {
            require_once __DIR__ ."/../../function/function.$function.php";
        }

        $this->status = cbTwoFactorRead($pdo, $accountId);

        // Auch dann, wenn sich die Einstellung nicht lesen lässt
        $this->required = cbTwoFactorRequired($pdo, $accountId) !== false;

        if( $this->secret() === null ) {
            $this->cancel();
        }
    }

    public function isOn(): bool
    {
        return is_array($this->status);
    }



    // Einrichten ----------------------------------------------------------------------------------

    public function start(
        ?string $password
    ): ?string
    {
        $error = cbPasswordCurrentCheck($this->pdo, $this->lang, $this->accountId, $password);

        if( $error !== null ) {
            return $error;
        }

        $secret = cbTotpEncrypt(random_bytes(20), $this->accountId);

        if( $secret === null ) {
            return $this->failed();
        }

        $_SESSION[self::SESSION] = ['userId' => $this->accountId, 'secret' => $secret, 'expires' => time() + self::SETUP_SECONDS];

        return null;
    }

    // Rückgabe: Notfall-Codes, sie lassen sich nur jetzt anzeigen, sonst die Fehlermeldung
    public function confirm(
        mixed $code
    ): array|string
    {
        $secret = $this->secret();

        if( $secret === null ) {
            return $this->lang['twoFactor']['error']['expired'];
        }

        $code = is_string($code) ? preg_replace('/\s+/', '', $code) : '';
        $timeStep = cbTotpMatch((string)cbTotpDecrypt($secret, $this->accountId), $code);

        if( $timeStep === null ) {
            return $this->lang['twoFactor']['error']['setup'];
        }

        $codes = cbTwoFactorEnable($this->pdo, $this->accountId, $this->ugcId, $secret, $timeStep);

        if( $codes === null ) {
            return $this->failed();
        }

        $this->cancel();

        return $codes;
    }

    public function cancel(): void
    {
        unset($_SESSION[self::SESSION]);
    }

    // Begonnene Einrichtung: Schlüssel zum Abtippen und Adresse für den QR-Code, null = keine. Der QR-Code entsteht im
    // Browser, der Schlüssel geht an keinen anderen Dienst.
    public function setup(
        string $email
    ): ?array
    {
        $secret = $this->secret();

        if( $secret === null ) {
            return null;
        }

        $key = cbTotpBase32((string)cbTotpDecrypt($secret, $this->accountId));
        $issuer = $this->lang['cmsName'] .' '. parse_url(C_BACKEND_URL, PHP_URL_HOST);

        return [
            'key' => $key,
            'uri' => 'otpauth://totp/'. rawurlencode("{$issuer}:{$email}") .'?'. http_build_query(['secret' => $key, 'issuer' => $issuer], '', '&', PHP_QUERY_RFC3986)
        ];
    }

    // Verschlüsselter Schlüssel einer begonnenen Einrichtung, null = keine oder abgelaufen
    private function secret(): ?string
    {
        $setup = $_SESSION[self::SESSION] ?? null;

        return $this->status === false && is_array($setup) && $setup['userId'] === $this->accountId && $setup['expires'] >= time() ? $setup['secret'] : null;
    }



    // Verwalten, wenn eingeschaltet ---------------------------------------------------------------

    // Rückgabe: neue Notfall-Codes, sonst die Fehlermeldung
    public function renewCodes(
        ?string $password,
        mixed $code
    ): array|string
    {
        return $this->authError($password, $code) ?? cbTwoFactorCodes($this->pdo, $this->accountId) ?? $this->failed();
    }

    public function disable(
        ?string $password,
        mixed $code
    ): ?string
    {
        if( $this->required ) {
            return $this->lang['twoFactor']['policy']['locked'];
        }

        return $this->authError($password, $code) ?? ( cbTwoFactorDisable($this->pdo, $this->accountId, 'disabled') ? null : $this->failed() );
    }

    // Der Code wird erst nach dem richtigen Passwort geprüft, sonst wäre er unnötig verbraucht
    private function authError(
        ?string $password,
        mixed $code
    ): ?string
    {
        return cbPasswordCurrentCheck($this->pdo, $this->lang, $this->accountId, $password)
            ?? cbTwoFactorCheck($this->pdo, $this->lang, $this->status, $code);
    }

    private function failed(): string
    {
        return $this->lang['user']['error'][25];
    }
}