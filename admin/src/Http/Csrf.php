<?php

namespace Cube\Http;

/* Schutz der Formulare eines Bereichs vor untergeschobenen Aufrufen (CSRF) */

// Der Hash gilt nur für diesen Bereich, diese Aktion, diese ID und die Sitzung des Benutzers (siehe cbFormHash).
final class Csrf
{
    public function __construct(
        private readonly string $zone,
        private readonly int $ugcId
    ) {}

    public function token(
        string $action,
        ?int $id = null
    ): string
    {
        return cbFormHash($this->zone, $action, $id === null ? null : (string)$id, $this->ugcId);
    }

    // Kommt das Formular von uns? Mit $id muss auch die ID im Formular dazu passen, außer es schickt keine mit.
    public function valid(
        Request $request,
        string $action,
        ?int $id = null,
        bool $idPosted = true
    ): bool
    {
        return ( $id === null || !$idPosted || $request->postId() === $id )
            && cbFormHashValid($request->post('hash'), $this->zone, $action, $id === null ? null : (string)$id, $this->ugcId);
    }
}
