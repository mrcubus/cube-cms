<?php

namespace Cube\Field;

use Cube\App;
use Cube\Container\ContainerType;
use Cube\ContainerPage\ContainerNav;
use Cube\ContainerPage\ContainerPageController;
use Cube\Field\Type\FieldType;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Http\UploadLimit;
use Cube\Post\PostColumnRepository;

/* Seiten der Felder eines Containers: Übersicht, Ansicht, Maske und Löschen */

final class FieldController extends ContainerPageController
{
    protected const ZONE = 'field';
    protected const AREA = 'fields';

    private readonly FieldRepository $fields;
    private readonly FieldService $service;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        foreach( ['cbAutolink', 'cbContrastColor', 'cbFieldBadgeColor', 'cbTransaction'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        $this->fields = new FieldRepository($app->pdo, C_TABLEPREFIX, $this->clientId);
        $this->service = new FieldService($app->pdo, $this->fields, new PostColumnRepository($app->pdo, C_TABLEPREFIX, $this->clientId), $app->access->ugcId());
    }

    public function handle(
        Request $request
    ): Response
    {
        $action = $request->action;

        if( !in_array($action, [null, 'delete', 'edit', 'new'], true) ) {
            return $this->toDashboard();
        }

        // Ein bestimmtes Feld
        if( $request->id )
        {
            $field = $this->attempt('find', fn() => $this->fields->find($request->id));

            if( !$field || !$this->enter($field->containerId) ) {
                return $this->toDashboard();
            }

            return match( $action ) {
                'delete' => $this->delete($request, $field),
                'edit'   => $this->edit($request, $field),
                default  => $this->show($field)
            };
        }

        $type = ( $request->param['type'] ?? null ) ?: null;

        if( !$this->enter((int)( $request->param['container'] ?? 0 )) || ( $type !== null && !in_array($type, FieldType::TYPES, true) ) ) {
            return $this->toDashboard();
        }

        return match( true ) {
            $action === null                   => $this->list(),
            $action === 'new' && $type !== null => $this->create($request, $type),
            default                            => $this->redirect()
        };
    }



    // Übersicht -----------------------------------------------------------------------------------

    private function list(): Response
    {
        $this->app->touch();

        $fields = $this->attempt('overview', fn() => $this->fields->all($this->container->id), []);
        $isSystem = fn(array $field) => Field::isSystemName($field['fieldname'], $this->container->type);

        return $this->page('fieldOverview.php', [
            'h1' => $this->lang['content']['fieldsSystem'],
            'toptabs' => $this->tabs(),
            'buttons' => [['dataModal' => 'lightboxFields'] + $this->button('newField', 'blue', icon: 'plus')],
            'systemFields' => array_filter($fields, $isSystem),
            'customFields' => array_filter($fields, fn(array $field) => !$isSystem($field)),
            'fieldTypes' => $this->fieldTypes()
        ]);
    }

    // Feldtypen für das Fenster "Neues Feld", sortiert nach ihrem Namen: [Typ => Name]
    private function fieldTypes(): array
    {
        $names = [];

        foreach( FieldType::TYPES as $type ) {
            $names[$type] = $this->lang['field']['type'][$type];
        }

        return cbSortAlphabet($names);
    }



    // Ansicht -------------------------------------------------------------------------------------

    private function show(
        Field $field,
        array $errors = []
    ): Response
    {
        $this->app->touch();

        $url = $this->url('edit', $field->id);
        $controls = $this->editControls($url);

        if( !$field->isSystem ) {
            $controls['buttons'] = [['dataModal' => 'lightboxDelete', 'ghost' => true] + $this->button('delete', 'red'), ...$controls['buttons']];
        }

        $unknown = ['date' => null, 'ugcId' => null];

        return $this->page('fieldView.php', $controls + $this->templateData($field->type, $this->choices($field->type), $field) + [
            'access' => $this->app->access,
            'errors' => $errors,
            'field' => $field->values + $this->counterpart($field),
            'tabs' => new FieldTabs($field->type, $field->isSystem ? $field->fieldname : null, true, $_SESSION['fields']['tab'] ?? null),
            'history' => $this->attempt('history', fn() => $this->fields->history($field->id), ['created' => $unknown, 'changed' => $unknown]),
            'rebuild' => isset($_SESSION['rebuildThumbnail'][$field->containerId][$field->id])
                || ( $field->type === 'thumbnail' && $this->attempt('job', fn() => $this->fields->hasJob($field->id), false) )
        ]);
    }



    // Löschen -------------------------------------------------------------------------------------

    private function delete(
        Request $request,
        Field $field
    ): Response
    {
        if( $field->isSystem || !$this->csrf->valid($request, 'delete', $field->id) ) {
            return $this->redirect(null, $field->id);
        }

        if( $this->service->delete($field, $this->lang['tab']['general']) )
        {
            $this->app->touch();
            return $this->redirect();
        }

        return $this->show($field, [$this->lang['field']['error'][85]]);
    }



    // Maske ---------------------------------------------------------------------------------------

    private function create(
        Request $request,
        string $type
    ): Response
    {
        $choices = $this->choices($type);

        // Thumbnails entstehen aus den Bildern eines Upload-Felds
        if( $type === 'thumbnail' && !$choices->uploads && !$choices->failed ) {
            return $this->redirect();
        }

        $this->app->touch();

        $form = $this->form($request, $type, $choices);

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, 'new', $this->container->id, idPosted: false) ) {
                return $this->redirect();
            }

            $id = $this->service->save($form);

            if( $id !== null ) {
                return $this->redirect(null, $id);
            }
        }

        // Die Maske beginnt beim ersten Tab
        else {
            $_SESSION['fields']['tab'] = 1;
        }

        return $this->formPage($form, [
            'h1' => $this->lang['headline']['fieldNew'],
            'formUrl' => $this->baseUrl() .'?'. cbBuildQuery(['action' => 'new', 'container' => $this->container->id, 'type' => $type]),
            // Ohne gültigen Ziel-Container ist der erste vorausgewählt
            'subfields' => $this->subfields($type, (int)( ( $form->data['containers'] ?? null ) ?: array_key_first($choices->all) ))
        ], $this->url());
    }

    private function edit(
        Request $request,
        Field $field
    ): Response
    {
        $this->app->touch();

        $form = $this->form($request, $field->type, $this->choices($field->type), $field);

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, 'edit', $field->id) ) {
                return $this->redirect(null, $field->id);
            }

            if( $this->service->save($form) !== null ) {
                return $this->redirect(null, $field->id);
            }
        }

        $form->data += $this->counterpart($field);

        return $this->formPage($form, [
            'formUrl' => $this->url('edit', $field->id),
            'subfields' => $this->subfields($field->type, $field->targetContainer)
        ], $this->url(null, $field->id));
    }

    private function form(
        Request $request,
        string $type,
        FieldChoices $choices,
        ?Field $field = null
    ): FieldForm
    {
        $form = new FieldForm($type, $this->container->id, $field, $request->postArray('field'), $request->file('field', 'watermarkFile'), $choices, $this->lang);

        if( $request->isIncomplete() ) {
            $form->errors[] = UploadLimit::lost($this->lang);
        }

        return $form;
    }

    private function formPage(
        FieldForm $form,
        array $data,
        string $back  # Seite beim Abbrechen
    ): Response
    {
        $system = $form->isSystem() ? $form->field->fieldname : null;

        return $this->page('fieldEdit.php', $data + $this->formControls($back) + $this->templateData($form->type, $form->choices, $form->field) + [
            'errors' => $form->errors,
            'field' => $form->data,
            'system' => $system,
            'tabs' => new FieldTabs($form->type, $system, false, $_SESSION['fields']['tab'] ?? null)
        ]);
    }



    // Angaben für Ansicht und Maske ---------------------------------------------------------------

    private function templateData(
        string $type,
        FieldChoices $choices,
        ?Field $field
    ): array
    {
        $target = $field?->targetContainer;

        return [
            'h1' => $field?->label,
            'toptabs' => $this->tabs(),
            'type' => $type,
            'choices' => $choices,

            // Beiträge des Containers am anderen Ende einer Relation
            'targetContainerZone' => ( $choices->all[$target ?? '']['type'] ?? null ) === 'content' ? 'content' : 'media'
        ];
    }

    // Was je nach Feldtyp zur Auswahl steht
    private function choices(
        string $type
    ): FieldChoices
    {
        // null = Abfrage gescheitert
        $labels = fn(array $types) => $this->attempt('labels', fn() => $this->fields->labels($this->container->id, $types));

        switch( $type )
        {
            case 'index':
                $index = $labels(['date', 'float', 'integer', 'coordinates', 'text']);
                return new FieldChoices(index: $index ?? [], failed: $index === null);

            case 'search':
                $serp = $labels(['float', 'integer', 'text']);
                return new FieldChoices(serp: $serp ?? [], failed: $serp === null);

            case 'thumbnail':
                $uploads = $labels(['upload']);
                return new FieldChoices(uploads: $uploads ?? [], failed: $uploads === null);

            case 'action':
                $action = $this->attempt('actionFields', fn() => $this->fields->actionFields($this->container->id));
                return new FieldChoices(action: $action ?? [], failed: $action === null);

            case 'link':
            case 'relation':
                return $this->containerChoices();
        }

        return new FieldChoices();
    }

    // Container, auf die ein Link oder eine Relation zeigen kann, auch ausgeblendete
    private function containerChoices(): FieldChoices
    {
        $rows = $this->attempt('containers', fn() => $this->containers->all());
        $trees = [];

        foreach( ['all' => null, 'content' => ContainerType::Content, 'media' => ContainerType::Media] as $name => $type ) {
            $trees[$name] = ContainerNav::tree(array_filter($rows ?? [], fn(array $row) => $type === null || $row['type'] === $type->value), $this->lang);
        }

        $trees['all'] = cbBuildFlatParentArray($trees['all']);

        $visible = array_filter($rows ?? [], fn(array $row) => $row['visibility'] === 'visible' && $this->app->access->container($row['type'], 'view', $row['id']));

        return new FieldChoices(...$trees, visible: array_column($visible, 'id', 'id'), failed: $rows === null);
    }

    // Gegenstück einer Relation: [targetFieldname, targetLabel, targetMode], leer, wenn es fehlt
    private function counterpart(
        Field $field
    ): array
    {
        if( $field->type !== 'relation' ) {
            return [];
        }

        $counterpart = $this->attempt('counterpart', fn() => $this->fields->counterpart($field));

        return [
            'targetFieldname' => $counterpart['fieldname'] ?? null,
            'targetLabel' => $counterpart['label'] ?? null,
            'targetMode' => $counterpart['mode'] ?? null
        ];
    }

    private function subfields(
        string $type,
        ?int $containerId
    ): array
    {
        return $type === 'relation' && $containerId ? $this->attempt('subfields', fn() => $this->fields->subfields($containerId), []) : [];
    }
}