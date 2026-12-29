<?php

namespace Cube\User;

/* Auswahlmöglichkeiten und Sperren in der Maske eines Benutzers */

final class UserOptions
{
    public function __construct(
        public readonly array $languages,  # Sprachen des Backends: [ID => Name], leer = nicht lesbar
        public readonly array $groups,     # Mögliche Gruppen wie im Baum: [ID => ['title' => ..., 'depth' => ...]]
        public readonly bool $withType,    # Darf den Typ (Admin oder Benutzer) festlegen
        public readonly bool $locked,      # Konto gehört auch anderen Mandanten: Profil und E-Mail-Adresse bleiben
        public readonly bool $own          # Eigenes Konto: E-Mail-Adresse und Passwort ändert man im Profil
    ) {}
}
