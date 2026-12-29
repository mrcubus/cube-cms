<?php

namespace Cube\ContainerPage;

use Cube\App;
use Cube\Container\ContainerType;
use Cube\GlobalSearch\AreaSearchPage;

/* Navigation links bei Beiträgen, Medien und den Seiten, die ihre Container einrichten */

final class ContainerNav
{
    // $rows sind die sichtbaren Container aus ManagedContainerRepository::visible(). Rückgabe: Angaben für cbNavMain() und cbNavSub()
    public static function build(
        App $app,
        ContainerType $type,
        array $rows,
        ?int $activeId = null,       # Geöffneter Container
        bool $searchActive = false,  # Ist die Suche über alle Container geöffnet?
    ): array
    {
        $zone = $type->value;
        $url = C_BACKEND_URL . $zone .'/';

        $tree = self::tree(array_map(fn(array $row) => [
            'active' => (int)$row['id'] === $activeId,
            'icon' => self::icon($row['icon']),
            'url' => $url .'?'. cbBuildQuery(['container' => $row['id']])
        ] + $row, $rows), $app->lang);

        return [
            'navMain' => $zone,
            'navSub' => [
                'headline' => $app->lang['navMain'][$zone],
                'items' => AreaSearchPage::navigation($app, $zone, $url, $tree, $searchActive)
            ]
        ];
    }

    // Einträge mit id, parentId und title als sortierter Baum
    public static function tree(
        array $rows,
        array $lang
    ): array
    {
        include_once C_BACKEND_PATH .'function/function.cbBuildNestedParentArray.php';

        $tree = cbBuildNestedParentArray($rows, $lang, null);
        cbSortNestedParentArray($tree, 'title', 'asc');

        return $tree;
    }

    // Symbol des Containers, sonst ein Ordner
    private static function icon(
        ?string $file
    ): string
    {
        $path = C_BACKEND_PATH .'img/icon/'. $file;

        return $file && pathinfo($path, PATHINFO_EXTENSION) === 'svg' && is_file($path)
            ? file_get_contents($path)
            : cbRenderSvg(C_BACKEND_PATH .'img/icon/folder.svg');
    }
}
