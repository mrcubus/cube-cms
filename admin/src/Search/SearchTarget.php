<?php

namespace Cube\Search;

use Cube\Api\ApiPolicy;
use Cube\App;
use Cube\Client\ClientPolicy;
use Cube\Container\ContainerPolicy;
use Cube\Container\ContainerType;
use Cube\Group\GroupPolicy;
use Cube\Relation\LookupRepository;
use Cube\RuleFolder\RuleFolderPolicy;
use Cube\Superadmin\SuperadminPolicy;
use Cube\TemplateFolder\TemplateFolderPolicy;
use Cube\User\UserPolicy;

/* Wo wird gesucht? Bereich und Container einer Suchmaske, geprüft mit denselben Rechten wie die Suchseite */

final class SearchTarget
{
    private function __construct(
        public readonly string $area,                 # Bereich, z.B. settingsRole oder content
        public readonly int|array|null $containerId,  # Container oder Ordner, im Auswahl-Dialog auch mehrere
        public readonly ?int $fieldId                 # Feld, für das der Auswahl-Dialog geöffnet ist
    ) {}

    // null = Bereich gibt es nicht, oder der Benutzer darf dort nicht suchen
    public static function find(
        App $app,
        string $area,
        ?int $containerId,
        ?int $fieldId
    ): ?self
    {
        $access = $app->access;

        // Auswahl-Dialog: Die Container stehen im Feld, nie in der Adresse
        if( $fieldId !== null && $containerId === null && ContainerType::tryFrom($area) )
        {
            $field = ( new LookupRepository($app->pdo, C_TABLEPREFIX, (int)$app->permission['clientId']) )->find($fieldId, $access);

            return $field && $field->type()->value === $area && $field->canSearch($access)
                ? new self($area, $field->target(), $field->id)
                : null;
        }

        $allowed = match( $area ) {
            'content', 'media'   => $containerId !== null && self::container($app, $area, $containerId),
            'rule', 'template'   => self::folder($app, $area, $containerId),
            'user'               => !empty($app->permission['clientId']) && ( new UserPolicy($access) )->canEnter(),
            'settingsApi'        => ( new ApiPolicy($access) )->canEnter(),
            'settingsClient'     => ( new ClientPolicy($access) )->canEnter(),
            'settingsContent'    => ( new ContainerPolicy($access, ContainerType::Content) )->canView(),
            'settingsMedia'      => ( new ContainerPolicy($access, ContainerType::Media) )->canView(),
            'settingsGroup'      => ( new GroupPolicy($access) )->canView(),
            'settingsRole'       => $access->admin('role', 'view'),
            'settingsRule'       => ( new RuleFolderPolicy($access) )->canView(),
            'settingsSuperadmin' => ( new SuperadminPolicy($access) )->canEnter(),
            'settingsTemplate'   => ( new TemplateFolderPolicy($access) )->canView(),
            'settingsWorkflow'   => $access->admin('workflow', 'view'),
            default              => false
        };

        return $allowed ? new self($area, $containerId, null) : null;
    }

    // Admins dürfen in jedem Container suchen, aber nur im eigenen Mandanten
    private static function container(
        App $app,
        string $area,
        int $id
    ): bool
    {
        return $app->access->container($area, 'view', $id)
            && $app->access->container($area, 'searchLocal', $id)
            && ( new LookupRepository($app->pdo, C_TABLEPREFIX, (int)$app->permission['clientId']) )->type($id)?->value === $area;
    }

    // Die Suchfelder sind in jedem Ordner gleich. Ohne Angabe genügt es, in irgendeinem suchen zu dürfen.
    private static function folder(
        App $app,
        string $area,
        ?int $id
    ): bool
    {
        $access = $app->access;
        $folders = array_intersect($access->containers($area, 'view'), $access->containers($area, 'searchLocal'));

        return $access->isAdmin() || ( $id === null ? $folders !== [] : in_array($id, $folders, true) );
    }
}
