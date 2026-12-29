<?php

namespace Cube\Container;

/* Beitragsarten und Medien-Ordner sind beide Container für Beiträge und unterscheiden sich nur in Einzelheiten */

// Der Wert steht in der Spalte `type` und ist zugleich der Bereich bei den Rechten.
enum ContainerType: string
{
    case Content = 'content';  # Beitragsart
    case Media = 'media';      # Medien-Ordner

    // Texte in der Sprachdatei, z.B. $lang['mediaContainer'], und Name der Angaben im Formular
    public function key(): string
    {
        return $this->value .'Container';
    }
}
