<?php

namespace Cube\RuleAssignment;

use Cube\App;
use Cube\ContainerPage\ContainerPageController;
use Cube\Field\FieldRepository;
use Cube\Http\Request;
use Cube\Http\Response;

/* Seiten für die Regeln eines Containers: Welche Regel gilt für welches Feld? Die Regeln selbst stehen in Rule/. */

final class RuleAssignmentController extends ContainerPageController
{
    protected const ZONE = 'containerRules';
    protected const AREA = 'rules';

    private readonly RuleAssignmentRepository $assignments;
    private readonly FieldRepository $fields;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $this->assignments = new RuleAssignmentRepository($app->pdo, C_TABLEPREFIX, $this->clientId);
        $this->fields = new FieldRepository($app->pdo, C_TABLEPREFIX, $this->clientId);
    }

    public function handle(
        Request $request
    ): Response
    {
        if( !in_array($request->action, [null, 'ajax', 'edit'], true) || !$this->enter((int)( $request->param['container'] ?? 0 )) ) {
            return $this->toDashboard();
        }

        // Auswahl für die Maske, null = Abfrage gescheitert
        $rules = $this->attempt('available', fn() => $this->assignments->available($this->container->id));
        $fields = $this->attempt('fields', fn() => array_column($this->fields->all($this->container->id), 'label', 'id'));

        // Ohne verfügbare Regeln gibt es nichts zuzuweisen
        if( !$rules || $fields === null ) {
            return $this->toDashboard();
        }

        $options = [
            'fields' => $fields,
            'rules' => $rules,
            'apply' => $this->labels('apply', RuleAssignmentForm::APPLY),
            'modes' => $this->labels('mode', RuleAssignmentForm::MODES)
        ];

        // Neue Zeile für die Maske, holt js/cb/rulesEdit.js
        if( $request->action === 'ajax' ) {
            return Response::html($this->view()->part('contentRulesRow.php', ['key' => cbRandomString(), 'row' => RuleAssignmentForm::blankRow(), 'options' => $options]));
        }

        // Eine Maske ohne die vorhandenen Zuweisungen würde sie beim Speichern löschen
        $assigned = $this->attempt('assigned', fn() => $this->assignments->assigned($this->container->id));

        if( $assigned === null ) {
            return $this->toDashboard();
        }

        $this->app->touch();

        return $request->action === 'edit' ? $this->edit($request, $options, $assigned) : $this->page('contentRulesView.php', $this->editControls($this->url('edit')) + [
            'h1' => $this->lang['headline']['rules'],
            'toptabs' => $this->tabs(),
            'rows' => $assigned
        ]);
    }

    private function edit(
        Request $request,
        array $options,
        array $rows
    ): Response
    {
        $errors = [];

        if( $request->isSubmitted() )
        {
            if( !$this->csrf->valid($request, 'edit', $this->container->id, idPosted: false) ) {
                return $this->redirect();
            }

            $form = RuleAssignmentForm::fromPost($request->postArray('rules'), array_keys($options['fields']), array_keys($options['rules']), $this->lang);
            $rows = $form->rows;
            $errors = $form->errors;

            if( !$errors )
            {
                if( $this->save($rows) ) {
                    return $this->redirect();
                }

                $errors = [$this->lang[$this->container->type->key()]['error'][11]];
            }
        }

        return $this->page('contentRulesEdit.php', $this->formControls($this->url()) + [
            'h1' => $this->lang['headline']['rules'],
            'toptabs' => $this->tabs(),
            'errors' => $errors,
            'formUrl' => $this->url('edit'),
            'rows' => $rows,
            'options' => $options
        ]);
    }

    private function save(
        array $rows
    ): bool
    {
        return $this->attempt('save', function() use ( $rows ): bool {
            $this->assignments->replace($this->container->id, $rows);
            return true;
        }, false);
    }

    private function labels(
        string $group,
        array $values
    ): array
    {
        return array_intersect_key(array_replace(array_flip($values), $this->lang['rule'][$group]), array_flip($values));
    }
}
