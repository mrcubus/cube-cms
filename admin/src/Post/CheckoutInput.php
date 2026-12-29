<?php

namespace Cube\Post;

use Cube\Http\Request;

/* Abgeschickte Aktion rund um Arbeitskopie und Freigabe */

final class CheckoutInput
{
    private function __construct(
        public readonly string $action,       # checkout|discard|checkin|withdraw|unlock|approve|reject|return, ungeprüft
        public readonly array $excluded,      # IDs der Felder ohne Häkchen "Übernehmen"
        public readonly ?string $stateAccept,  # "Trotzdem einchecken/freigeben": Stand, der dabei angezeigt wurde
        public readonly ?string $comment
    ) {}

    public static function fromRequest(
        Request $request
    ): self
    {
        $texts = fn(string $key) => array_filter($request->postArray($key), 'is_string');
        $action = $request->post('approvalAction');
        $comment = $request->post('approvalComment');

        return new self(
            is_string($action) ? $action : '',
            array_map('intval', array_values(array_diff($texts('changeShown'), $texts('changeTake')))),
            cbPostStateInput($request->post('stateAccept')),
            is_string($comment) ? $comment : null
        );
    }
}
