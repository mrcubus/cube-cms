<?php

namespace Cube\Structure;

use Cube\App;
use Cube\ContainerPage\ContainerPageController;
use Cube\Http\Request;
use Cube\Http\Response;

/* Seiten für die Struktur eines Containers: Ansicht und Maske */

final class StructureController extends ContainerPageController
{
    protected const ZONE = 'structure';
    protected const AREA = 'structure';

    private readonly StructureRepository $structures;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        include_once C_BACKEND_PATH .'function/function.cbFieldBadgeColor.php';

        $this->structures = new StructureRepository($app->pdo, C_TABLEPREFIX, $this->clientId);
    }

    public function handle(
        Request $request
    ): Response
    {
        if( !in_array($request->action, [null, 'edit'], true) || !$this->enter((int)( $request->param['container'] ?? 0 )) ) {
            return $this->toDashboard();
        }

        $this->app->touch();

        $structure = Structure::fromJson($this->container->structure) ?? new Structure([], []);
        $fields = $this->attempt('fields', fn() => $this->structures->fields($this->container->id, array_column($this->containers->all(), 'id')));

        // Das Gegenstück von Absätzen lässt sich nicht neu aufnehmen, behält aber seinen Platz
        $used = $structure->fieldIds();
        $allowed = array_filter($fields ?? [], fn(array $field, int $id) => !$field['isEmbedded'] || in_array($id, $used), ARRAY_FILTER_USE_BOTH);

        if( $request->action === null ) {
            return $this->structurePage('structureView.php', $structure, $allowed, $this->editControls($this->url('edit')));
        }

        $errors = [];

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, 'edit', $this->container->id, idPosted: false) ) {
                return $this->redirect();
            }

            $form = StructureForm::fromPost($request->postArray('structure'), $allowed);
            $error = $this->save($form, $fields === null);

            if( $error === null ) {
                return $this->redirect();
            }

            $structure = $form->input;
            $errors = [$this->lang['content']['structure']['error'][$error]];
        }

        // Ohne Tab ließe sich nichts ablegen
        if( !$structure->tabs ) {
            $structure = new Structure(['Tab'], [['rows' => []]]);
        }

        // Zur Auswahl steht, was noch nicht verwendet wird und nicht auf den Papierkorb zeigt
        $used = $structure->fieldIds();

        return $this->structurePage('structureEdit.php', $structure, $allowed, $this->formControls($this->url()) + [
            'errors' => $errors,
            'formUrl' => $this->url('edit'),
            'available' => array_filter($allowed, fn(array $field, int $id) => !$field['isTrashed'] && !in_array($id, $used), ARRAY_FILTER_USE_BOTH)
        ]);
    }

    // Rückgabe: Nummer der Meldung, null = gespeichert
    private function save(
        StructureForm $form,
        bool $failed  # Felder ließen sich nicht lesen
    ): ?int
    {
        if( $failed ) {
            return 3;
        }

        if( !$form->clean->tabs ) {
            return 1;
        }

        $saved = $this->attempt('save', function() use ( $form ): bool {
            $this->structures->save($this->container->id, $form->clean, $this->app->access->ugcId());
            return true;
        }, false);

        return $saved ? null : 3;
    }

    private function structurePage(
        string $template,
        Structure $structure,
        array $fields,
        array $data
    ): Response
    {
        // Zuletzt geöffneter Tab, siehe Ajax\UiState
        $tab = $_SESSION['structure'][$this->container->id] ?? '';

        return $this->page($template, $data + [
            'h1' => $this->lang['headline']['structure'],
            'toptabs' => $this->tabs(),
            'structure' => $structure,
            'fields' => $fields,
            'activeTab' => isset($structure->tabs[$tab]) ? (string)$tab : (string)array_key_first($structure->tabs)
        ]);
    }
}
