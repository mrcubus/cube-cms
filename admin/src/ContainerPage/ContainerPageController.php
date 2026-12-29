<?php

namespace Cube\ContainerPage;

use Cube\App;
use Cube\Container\ContainerType;
use Cube\Http\AreaController;
use Cube\Http\Response;

/* Gemeinsames der Seiten, die einen Container einrichten: Felder, Struktur, Regeln */

// Links steht der Baum der Beitragsarten bzw. Medien-Ordner, oben die Reiter des Containers. Jeder Aufruf beginnt mit
// enter(): Es lädt den Container und prüft das Recht. Erst danach gibt es $this->container.
abstract class ContainerPageController extends AreaController
{
    protected const SEARCHABLE = false;

    protected readonly ManagedContainerRepository $containers;
    protected readonly ManagedContainer $container;
    protected readonly int $clientId;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $this->clientId = (int)( $app->permission['clientId'] ?? 0 );
        $this->containers = new ManagedContainerRepository($app->pdo, C_TABLEPREFIX, $this->clientId);
    }

    // false = Container gibt es nicht oder der Benutzer darf ihn nicht verwalten
    protected function enter(
        ?int $id
    ): bool
    {
        $container = $id ? $this->attempt('container', fn() => $this->containers->find($id)) : null;

        if( !$container || !$this->app->access->containerManage($container->type->value, $container->id) ) {
            return false;
        }

        $this->container = $container;

        return true;
    }

    // Bereich der Vorlage ist die Art des Containers
    protected function page(
        string $template,
        array $data
    ): Response
    {
        return parent::page($template, $data + ['container' => $this->container, 'zone' => $this->container->type->value]);
    }

    // Seiten ohne eigene ID gehören zum Container
    protected function url(
        ?string $action = null,
        ?int $id = null
    ): string
    {
        return $this->baseUrl() .'?'. cbBuildQuery(array_filter([
            'action' => $action,
            'container' => $id === null ? $this->container->id : null,
            'id' => $id
        ], fn($value) => $value !== null));
    }

    // Seite der Beiträge dieses Containers
    private function postsUrl(
        ?string $action = null
    ): string
    {
        return C_BACKEND_URL . $this->container->type->value .'/?'. cbBuildQuery(array_filter(['action' => $action, 'container' => $this->container->id]));
    }

    protected function tabs(
        ?string $active = null,
        ?int $id = null
    ): array
    {
        $type = $this->container->type;
        $query = '/?'. cbBuildQuery(['container' => $this->container->id]);

        $tabs = [
            ['icon' => cbRenderSvg(C_BACKEND_PATH .'img/icon/arrow-left.svg')] + $this->tab('overview', $this->postsUrl(), false),
            $this->tab('search', $this->postsUrl('search'), false)
        ];

        if( isset($_SESSION[$type->value][$this->container->id]['search']['fields']) ) {
            $tabs[] = $this->tab('searchResult', $this->postsUrl('searchResult'), false);
        }

        if( $this->container->hasTrash && $this->attempt('trash', fn() => $this->containers->hasDeletedPosts($this->container->id, $this->app->access->ugcId()), false) ) {
            $tabs[] = $this->tab('trash', $this->postsUrl('trash'), false);
        }

        // Ohne verfügbare Regeln gibt es den Reiter nicht, außer man ist schon dort
        $rules = static::AREA === 'rules' || $this->attempt('rules', fn() => $this->containers->hasRules($this->container->id), false);

        foreach( ['fields', 'structure', ...( $rules ? ['rules'] : [] )] as $area ) {
            $tabs[] = $this->tab($area, C_BACKEND_URL . $area . $query, static::AREA === $area);
        }

        $tabs[] = $type === ContainerType::Content
            ? $this->tab('editContentContainer', C_BACKEND_URL .'settingsContent/?'. cbBuildQuery(['id' => $this->container->id]), false)
            : $this->tab('editMediaContainer', C_BACKEND_URL .'settingsMedia/?'. cbBuildQuery(['id' => $this->container->id]), false);

        return $tabs;
    }

    protected function navigation(): array
    {
        $type = $this->container->type;
        $access = $this->app->access;
        $rows = $this->attempt('navigation', fn() => $this->containers->visible($type, $access->isAdmin() ? null : $access->containers($type->value, 'view')), []);

        return ContainerNav::build($this->app, $type, $rows, $this->container->id);
    }

    // Knöpfe und Tastenkürzel einer Maske, $back ist die Seite beim Abbrechen
    protected function formControls(
        string $back
    ): array
    {
        return [
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $back),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit')
        ];
    }

    // Knopf und Tastenkürzel zum Bearbeiten
    protected function editControls(
        string $url
    ): array
    {
        return [
            'buttons' => [$this->button('edit', 'blue', $url, 'pencil')],
            'script' => cbShortcut('e', $url)
        ];
    }
}
