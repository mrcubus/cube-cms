<?php

namespace Cube\Form;

/* Befristung aus einer Maske: Beginn und Ende mit Datum und Uhrzeit */

// Ein Zeitpunkt ist ['date' => 'JJJJ-MM-TT', 'time' => 'HH:MM'], beides null = keine Angabe. Nach einer Eingabe
// steht hier auch ein ungültiges Datum, damit es in der Maske stehen bleibt.
final class Period
{
    // Ergebnis von error()
    public const MISSING = 0;
    public const WRONG_START = 1;
    public const WRONG_END = 2;
    public const WRONG_ORDER = 3;

    private function __construct(
        public readonly array $from,
        public readonly array $till
    ) {}

    public static function none(): self
    {
        return new self(['date' => null, 'time' => null], ['date' => null, 'time' => null]);
    }

    public static function fromDatabase(
        ?string $from,
        ?string $till
    ): self
    {
        $moment = fn(?string $value) => $value === null
            ? ['date' => null, 'time' => null]
            : ['date' => date('Y-m-d', strtotime($value)), 'time' => date('H:i', strtotime($value))];

        return new self($moment($from), $moment($till));
    }

    // Angaben aus dem Formular. Erlaubt sind auch andere Schreibweisen, z.B. 01.05.2026. Ohne Uhrzeit gilt 0:00 Uhr.
    public static function fromPost(
        mixed $from,
        mixed $till
    ): self
    {
        require_once __DIR__ .'/../../function/function.cbValidateDate.php';

        $moment = function(mixed $posted): array
        {
            $part = fn(string $key) => is_array($posted) && is_string($posted[$key] ?? null) && $posted[$key] !== '' ? $posted[$key] : null;

            $date = $part('date');
            $time = strtotime($part('time') ?? '');

            return [
                'date' => $date === null ? null : ( cbValidateDate($date) ?: $date ),
                'time' => $time === false ? ( $date === null ? null : '00:00' ) : date('H:i', $time)
            ];
        };

        return new self($moment($from), $moment($till));
    }

    // Was stimmt nicht? null = in Ordnung. Beginn oder Ende darf fehlen, aber nicht beides.
    public function error(): ?int
    {
        $ok = fn(array $moment) => $moment['date'] === null || cbValidateDate($moment['date']) !== false;

        return match( true ) {
            $this->from['date'] === null && $this->till['date'] === null => self::MISSING,
            !$ok($this->from) => self::WRONG_START,
            !$ok($this->till) => self::WRONG_END,
            $this->start() !== null && $this->end() !== null && $this->start() > $this->end() => self::WRONG_ORDER,
            default => null
        };
    }

    // Beginn und Ende für die Datenbank, null = keine oder ungültige Angabe
    public function start(): ?string
    {
        return self::datetime($this->from);
    }

    public function end(): ?string
    {
        return self::datetime($this->till);
    }

    // Außerhalb eines begrenzten Zeitraums gilt das Gegenteil des eingestellten Status
    public static function activeNow(
        string $status,
        bool $limited,
        ?string $from,
        ?string $till
    ): bool
    {
        $from = strtotime($from ?? '');
        $till = strtotime($till ?? '');
        $outside = $limited && ( ( $from !== false && $from > time() ) || ( $till !== false && $till < time() ) );

        return ( $status === 'active' ) !== $outside;
    }

    private static function datetime(
        array $moment
    ): ?string
    {
        require_once __DIR__ .'/../../function/function.cbValidateDate.php';

        // PHP würde manches ungültige Datum als Zeitpunkt lesen, z.B. "x" als Zeitzone
        return $moment['date'] === null || cbValidateDate($moment['date']) === false ? null : "{$moment['date']} {$moment['time']}:00";
    }
}
