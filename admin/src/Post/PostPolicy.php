<?php

namespace Cube\Post;

use Cube\Access\Access;

/* Wer darf in einem Container was? */

// Ob ein Beitrag überhaupt sichtbar ist, klärt schon der PostController.
final class PostPolicy
{
    private readonly string $zone;

    public function __construct(
        private readonly Access $access,
        private readonly PostArea $area
    )
    {
        $this->zone = $area->type->value;
    }

    public function canSearch(): bool
    {
        return $this->has('searchLocal');
    }

    public function canCreate(): bool
    {
        return $this->has('new');
    }

    // Bei "Auschecken erforderlich" gilt das für die eigene Arbeitskopie, siehe Checkout
    public function canEdit(): bool
    {
        return $this->area->hasWorkflow && $this->has('edit');
    }

    // Löschen, endgültig löschen und wiederherstellen
    public function canDelete(
        Post $post
    ): bool
    {
        return $this->has('view')
            && ( $this->has('delete') || ( $this->has('deleteOwn') && $post->createdBy === $this->access->ugcId() ) );
    }

    // Darf der Benutzer den Papierkorb leeren? Mit "Eigene löschen" verschwinden nur eigene Beiträge.
    public function canClearTrash(): bool
    {
        return $this->area->usesTrash && ( $this->has('delete') || $this->has('deleteOwn') );
    }

    public function clearsOnlyOwn(): bool
    {
        return !$this->has('delete');
    }

    // Sperre eines ausgecheckten Beitrags aufheben
    public function canUnlock(): bool
    {
        return $this->access->admin('content', 'edit');
    }

    // Felder, Struktur und Regeln des Containers
    public function canManage(): bool
    {
        return $this->access->containerManage($this->zone, $this->area->id);
    }

    // Container selbst bearbeiten, auch die Spalten der Übersicht für alle festlegen
    public function canEditContainer(): bool
    {
        return $this->access->admin($this->zone, 'edit');
    }

    private function has(
        string $right
    ): bool
    {
        return $this->access->container($this->zone, $right, $this->area->id);
    }
}
