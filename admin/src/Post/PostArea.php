<?php

namespace Cube\Post;

use Cube\App;
use Cube\Container\ContainerType;

/* Container, in dem gerade gearbeitet wird: Einstellungen, Felder und Struktur */

// Die Funktionen für Felder (prüfen, speichern, anzeigen) erwarten diese Angaben als Arrays, deshalb bleiben sie hier so.
final class PostArea
{
    private function __construct(
        public readonly ContainerType $type,
        public readonly int $id,
        public readonly string $name,
        public readonly bool $usesTrash,
        public readonly bool $hasWorkflow,       # Ohne Standard-Workflow lässt sich nichts anlegen oder bearbeiten
        public readonly bool $requiresCheckout,  # Bearbeitet wird nur eine Arbeitskopie (nicht bei Medien)
        public readonly array $container,        # cbContentContainerRead()
        public readonly array $fields,           # cbContentContainerFields(): all, view, edit
        public readonly array $structure         # cbContentContainerStructure(): all, view, edit, je null ohne Struktur
    ) {}

    // null = Container gibt es nicht
    public static function load(
        App $app,
        int $id
    ): ?self
    {
        foreach( ['cbBuildNestedParentArray', 'cbContentContainerRead', 'cbContentContainerFields', 'cbContentContainerStructure'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        $container = cbContentContainerRead($app->pdo, $app->permission, $id);

        if( !$container ) {
            return null;
        }

        $type = ContainerType::from($container['type']);
        $fields = cbContentContainerFields($app->pdo, $app->permission, $id);

        return new self(
            $type,
            $id,
            $container['name'],
            $container['trash'] === 'enabled',
            $container['defaultWorkflow'] !== null,
            $type === ContainerType::Content && !empty($container['checkout']),
            $container,
            $fields,
            cbContentContainerStructure($app->lang, $app->pdo, $app->permission, $id, $fields)
        );
    }

    // Gibt es in der Maske überhaupt etwas auszufüllen?
    public function hasForm(): bool
    {
        return array_filter($this->structure['edit']['fieldsets'] ?? [], fn(array $fieldset) => !empty($fieldset['rows'])) !== [];
    }

    // Steht in der Maske mindestens ein Feld, das der Benutzer ändern darf?
    public function hasWritableField(): bool
    {
        foreach( $this->structure['edit']['fieldsets'] ?? [] as $fieldset ) {
            foreach( $fieldset['rows'] as $row ) {
                foreach( $row['blocks'] as $block ) {
                    foreach( $block as $id ) {
                        if( isset($this->fields['edit'][$id]) && $this->fields['edit'][$id]['readonly'] === null ) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }
}
