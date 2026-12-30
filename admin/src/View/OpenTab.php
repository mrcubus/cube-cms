<?php

namespace Cube\View;

/* Reiter einer Seite: Welcher ist offen? */

// Den zuletzt angeklickten Reiter merkt sich Ajax\UiState in der Session. Gibt es ihn auf der Seite nicht (mehr), ist der erste offen.
// In der Vorlage: button(2) hinter data-tab="2" und panel(2) hinter der Klasse _tab-2.
final class OpenTab
{
    public readonly int $number;

    public function __construct(
        mixed $remembered,  # $_SESSION[$zone]['tab'] ?? null
        array $tabs         # Nummern der Reiter auf dieser Seite, der erste ist der Standard
    )
    {
        $this->number = is_scalar($remembered) && in_array((int)$remembered, $tabs, true) ? (int)$remembered : (int)( $tabs[0] ?? 1 );
    }

    // Kennzeichnung des Knopfs, leer = nicht offen
    public function button(
        int $number
    ): string
    {
        return $number === $this->number ? ' class="a"' : '';
    }

    // Klasse des Bereichs, "x" blendet ihn aus
    public function panel(
        int $number
    ): string
    {
        return $number === $this->number ? '' : ' x';
    }
}
