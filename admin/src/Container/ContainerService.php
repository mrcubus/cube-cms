<?php

namespace Cube\Container;

use Cube\Access\Access;
use PDOException;

/* Beitragsarten und Medien-Ordner für die Maske laden und speichern */

final class ContainerService
{
    // Ist beim Laden für die Maske eine Abfrage fehlgeschlagen?
    private bool $failed = false;

    public function __construct(
        private readonly ContainerRepository $containers,
        private readonly ContainerType $type,
        private readonly Access $access,
        private readonly array $lang
    ) {}

    // Maske mit den gespeicherten Angaben, null = neuer Container
    public function form(
        ?Container $container
    ): ContainerForm
    {
        return $container ? ContainerForm::fromContainer($container, $this->choices($container)) : ContainerForm::blank($this->choices(null));
    }

    // Angaben prüfen und speichern, $container null = neuer Container.
    // Rückgabe: ID des gespeicherten Containers, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?Container $container,
        array $post
    ): int|ContainerForm
    {
        $this->failed = false;

        $form = ContainerForm::fromPost($post, $this->choices($container), $this->type, $this->lang);
        $failure = $this->lang[$this->type->key()]['error'][11];

        // Nicht speichern: Ohne die Listen gingen Eltern-Element, Workflow oder Template verloren
        if( $this->failed ) {
            $form = $form->withError($failure);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            return $this->containers->transaction(fn() => $container ? $this->update($container, $form) : $this->create($form));
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withError($failure);
        }
    }

    // Neuer Container mit einem leeren Tab und den Standardfeldern
    private function create(
        ContainerForm $form
    ): int
    {
        $tab = cbRandomString(10);

        $id = $this->containers->insert($form->columns() + [
            'depth' => $this->depth($form),
            'structure' => json_encode(['tabs' => [$tab => $this->lang['tab']['general']], 'fieldsets' => [$tab => ['rows' => []]]])
        ], $this->access->ugcId());

        $fieldIds = [];

        foreach( DefaultFields::of($this->type) as $name => $columns )
        {
            // Eltern-Beiträge kommen aus demselben Container, das Vorschaubild entsteht aus der Datei
            $columns += match( $name ) {
                'parent'  => ['containers' => "[$id]"],
                'preview' => ['targetField' => $fieldIds['file']],
                default   => []
            };

            $fieldIds[$name] = $this->containers->insertField($id, [
                'fieldname' => $name,
                'label' => $this->lang['field']['defaultLabel'][$name]
            ] + $columns, $this->access->ugcId());
        }

        return $id;
    }

    private function update(
        Container $container,
        ContainerForm $form
    ): int
    {
        $columns = $form->columns();
        $moved = $form->parentId !== $container->parentId;
        $depth = $moved ? $this->depth($form) : $container->depth;

        // Die Version steigt nur, wenn sich etwas geändert hat
        $this->containers->update($container->id, $columns + ['depth' => $depth], $container->differsFrom($columns), $this->access->ugcId());

        if( $moved ) {
            $this->containers->updateChildDepths($container->id, $depth);
        }

        return $container->id;
    }

    // Tiefe unter dem gewählten Eltern-Element, oberste Ebene = 1
    private function depth(
        ContainerForm $form
    ): int
    {
        return $form->parentId === null ? 1 : ( $this->containers->find($form->parentId)?->depth ?? 0 ) + 1;
    }

    private function choices(
        ?Container $container
    ): ContainerChoices
    {
        return new ContainerChoices(
            [0 => ['title' => $this->lang['content']['emptyOption'], 'depth' => 0]]
                + $this->read('parents', fn() => $this->containers->parents($this->lang, $container?->id)),
            $this->read('workflows', fn() => $this->containers->workflows()),
            // Ein Template nennt die Container, für die es Standard sein darf. Einen neuen kann noch keines kennen.
            $container ? $this->read('templates', fn() => $this->containers->templates($container->id)) : [],
            cbGetListSvgContainerIcons(C_BACKEND_PATH .'img/icon', $this->lang)
        );
    }

    // Liste lesen. Ein Fehler wird protokolliert und gemerkt, dann ist sie leer.
    private function read(
        string $what,
        callable $query
    ): array
    {
        try {
            return $query();
        } catch( PDOException $e ) {
            $this->failed = true;
            $this->log($what, $e);
            return [];
        }
    }

    private function log(
        string $what,
        PDOException $e
    ): void
    {
        error_log("PDO error ContainerService {$what}: ". $e->getMessage());
    }
}
