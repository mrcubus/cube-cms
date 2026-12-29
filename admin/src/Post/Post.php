<?php

namespace Cube\Post;

/* Basisdaten eines Beitrags oder Medien-Eintrags. Die Inhalte der Felder liest cbContentContainerContent(). */

final class Post
{
    private function __construct(
        public readonly int $id,
        public readonly int $containerId,
        public readonly ?int $parentId,
        public readonly ?string $title,
        public readonly string $workflow,  # active|inactive|draft|private
        public readonly ?string $online,
        public readonly ?string $offline,
        public readonly ?int $templateId,
        public readonly int $createdBy,    # user_group_client.id
        public readonly bool $deleted,     # Liegt im Papierkorb
        public readonly array $row         # Alle Spalten, z.B. für den Export
    ) {}

    // $row ist das Ergebnis von cbPostRead()
    public static function fromRow(
        array $row
    ): self
    {
        return new self(
            (int)$row['id'],
            (int)$row['containerId'],
            $row['parentId'] ? (int)$row['parentId'] : null,
            $row['title'],
            $row['workflow'],
            $row['online'],
            $row['offline'],
            $row['templateId'] === null ? null : (int)$row['templateId'],
            (int)$row['createdBy'],
            $row['deleted'] == 1,
            $row
        );
    }

    // Status, wie ihn die Seiten anzeigen: ein aktiver Beitrag kann auch geplant, ungeplant oder abgelaufen sein
    public function status(): string
    {
        $now = date('Y-m-d H:i');

        return match( true ) {
            $this->workflow !== 'active'                         => $this->workflow,
            $this->online === null                               => 'unplanned',
            $this->online > $now                                 => 'planned',
            $this->offline !== null && $this->offline < $now     => 'expired',
            default                                              => 'active'
        };
    }
}
