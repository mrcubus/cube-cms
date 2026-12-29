<?php

namespace Cube\User;

use Closure;
use Cube\Form\Period;

/* Inhalt der Maske eines Benutzers, dazu die Meldungen nach einer Prüfung */

final class UserForm
{
    private const DATE_FORMATS = ['d F, Y', 'd M Y', 'd.m.Y', 'm/d/Y', 'Y-m-d', 'Y/m/d'];
    private const TIME_FORMATS = ['12h', '24h'];

    private function __construct(
        public readonly UserOptions $options,
        public readonly bool $isNew,
        public readonly array $profile,           # [Spalte aus User::PROFILE => Wert]
        public readonly string $status,
        public readonly bool $limited,
        public readonly Period $period,
        public readonly string $type,
        public readonly ?int $groupId,            # null = Gruppe bleibt
        public readonly ?string $email,           # Neuer Benutzer: seine E-Mail-Adresse, sonst die gewünschte neue
        public readonly ?string $emailRepeat,
        public readonly bool $removePendingEmail = false,
        public readonly bool $sendNewPassword = false,
        public readonly array $errors = []
    ) {}

    // Neuer Benutzer mit den Vorgaben
    public static function blank(
        UserOptions $options,
        array $lang
    ): self
    {
        $profile = ['language' => 1, 'dateFormat' => $lang['defaultDateFormat'], 'timeFormat' => $lang['defaultTimeFormat']];

        return new self($options, true, $profile + array_fill_keys(array_keys(User::PROFILE), null), 'inactive', false, Period::none(), 'user', null, null, null);
    }

    public static function fromUser(
        User $user,
        UserOptions $options
    ): self
    {
        $formats = ['dateFormat' => $user->dateFormat(), 'timeFormat' => $user->timeFormat()];

        return new self(
            $options,
            false,
            $formats + $user->profile,
            $user->status,
            $user->limited,
            Period::fromDatabase($user->validFrom, $user->validTill),
            $user->type,
            $user->groupId,
            null,
            null
        );
    }

    // Abgeschickte Angaben übernehmen, geprüft wird mit check(). Unerlaubte Werte einer Auswahl werden durch den
    // Standard ersetzt, Angaben zu gesperrten Feldern ignoriert.
    public static function fromPost(
        array $post,    # Angaben aus dem Formular (user[...])
        ?User $user,    # Bisheriger Benutzer, null = neuer Benutzer
        UserOptions $options
    ): self
    {
        $text = fn(string $key) => is_string($post[$key] ?? null) && $post[$key] !== '' ? $post[$key] : null;
        $choice = fn(string $key, array $allowed, mixed $default) => in_array($text($key), $allowed, true) ? $text($key) : $default;

        $languages = array_map('strval', array_keys($options->languages));
        $profile = [];

        foreach( User::PROFILE as $field => $length ) {
            $profile[$field] = match( $field ) {
                'language'   => (int)$choice($field, $languages, $user?->profile['language'] ?? 1),
                'dateFormat' => $choice($field, self::DATE_FORMATS, 'Y-m-d'),
                'timeFormat' => $choice($field, self::TIME_FORMATS, '12h'),
                default      => $text($field)
            };
        }

        $limited = $text('valid') === 'limited';
        $email = trim($text('email'. ( $user ? 'New' : '' )) ?? '');
        $repeat = trim($text('email'. ( $user ? 'NewRepeat' : 'Repeat' )) ?? '');
        $emailLocked = $options->locked || $options->own;

        return new self(
            $options,
            $user === null,
            $options->locked ? $user->profile : $profile,
            $choice('status', ['active'], 'inactive'),
            $limited,
            $limited ? Period::fromPost($post['validFrom'] ?? null, $post['validTill'] ?? null) : Period::none(),
            $options->withType ? $choice('type', ['admin'], 'user') : 'user',
            (int)$choice('group', array_map('strval', array_keys($options->groups)), null) ?: null,
            $emailLocked || $email === '' ? null : strtolower($email),
            $emailLocked || $repeat === '' ? null : strtolower($repeat),
            !$emailLocked && isset($post['removePendingEmail']),
            !$options->own && isset($post['sendNewPassword'])
        );
    }

    // Angaben prüfen. $emailError(E-Mail-Adresse) prüft, ob sie noch frei ist, und liefert sonst die Nummer der Meldung.
    public function check(
        array $lang,
        Closure $emailError
    ): self
    {
        $text = $lang['user']['error'];

        return $this->withErrors([
            ...( $this->options->locked ? [] : $this->checkProfile($lang) ),
            ...( $this->limited && ( $error = $this->period->error() ) !== null ? [$text[[
                Period::MISSING => 18,
                Period::WRONG_START => 19,
                Period::WRONG_END => 20,
                Period::WRONG_ORDER => 21
            ][$error]]] : [] ),
            ...$this->checkEmail($lang, $emailError)
        ]);
    }

    // Eine frühere Prüfung zählt danach nicht mehr
    public function withErrors(
        array $errors
    ): self
    {
        return new self(...['errors' => $errors] + get_object_vars($this));
    }

    // Nur das Profil austauschen, die anderen Angaben bleiben
    public function withProfile(
        array $profile
    ): self
    {
        return new self(...['profile' => $profile] + get_object_vars($this));
    }

    // Würde der Benutzer mit diesen Angaben gerade als aktiv gelten?
    public function isActive(): bool
    {
        return Period::activeNow($this->status, $this->limited, $this->period->start(), $this->period->end());
    }

    // Zu speichernde Spalten der Zuordnung zum Mandanten
    public function assignment(): array
    {
        return [
            'status' => $this->status,
            'valid' => $this->limited ? 'limited' : 'permanent',
            'validFrom' => $this->period->start(),
            'validTill' => $this->period->end()
        ];
    }

    private function checkProfile(
        array $lang
    ): array
    {
        $errors = [];
        $text = $lang['user']['error'];

        foreach( User::PROFILE as $field => $length )
        {
            $value = $this->profile[$field];

            // Vor- und Nachname sind Pflicht
            if( in_array($field, ['firstname', 'lastname'], true) && trim($value ?? '') === '' ) {
                $errors[] = $text[$field === 'firstname' ? 12 : 13];
            } elseif( $length !== null && mb_strlen($value ?? '', 'UTF-8') > $length ) {
                $errors[] = sprintf($text[14], $lang['label'][$field], $length);
            }
        }

        // Sprachen nicht lesbar: nicht speichern, sonst würde die Sprache zurückgesetzt
        if( !$this->options->languages ) {
            $errors[] = $text[25];
        }

        return $errors;
    }

    private function checkEmail(
        array $lang,
        Closure $emailError
    ): array
    {
        require_once __DIR__ .'/../../function/function.cbValidateEmail.php';

        // Bearbeiten: Ohne Angabe bleibt die bisherige Adresse
        if( !$this->isNew && $this->email === null && $this->emailRepeat === null ) {
            return [];
        }

        $text = $lang['user']['error'];

        if( $this->isNew && $this->email === null ) {
            return [$text[10]];
        }

        if( $this->email !== $this->emailRepeat ) {
            return [$text[$this->isNew ? 1 : 15]];
        }

        if( mb_strlen($this->email, 'UTF-8') > 200 ) {
            return [sprintf($text[14], $lang['label'][$this->isNew ? 'email' : 'emailNew'], 200)];
        }

        if( !cbValidateEmail($this->email) ) {
            return [$text[$this->isNew ? 2 : 16]];
        }

        $error = $emailError($this->email);

        return $error === null ? [] : [$text[$error]];
    }
}
