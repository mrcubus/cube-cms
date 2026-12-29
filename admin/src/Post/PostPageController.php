<?php

namespace Cube\Post;

use Cube\App;
use Cube\Container\ContainerType;
use Cube\ContainerPage\ContainerNav;
use Cube\ContainerPage\ManagedContainerRepository;
use Cube\Http\AreaController;
use Cube\Http\Response;

/* Gemeinsames aller Seiten der Beiträge und Medien-Einträge: Navigation, Reiter, Adressen */

// Welche Seite zuständig ist und ob der Benutzer Container und Beitrag sehen darf, hat der PostController schon geklärt.
// Sortierung und Suche merkt sich jeder Container getrennt: $_SESSION['content'][Container-ID].
abstract class PostPageController extends AreaController
{
    // Funktionen, die Eingabefelder, Prüfung und Anzeige voraussetzen. cbThis() ist für selbst geschriebene Regeln da.
    private const FUNCTIONS = [
        'function/function.cbApplyInputMask.php',
        'function/function.cbAutolink.php',
        'function/function.cbContentPath.php',
        'function/function.cbCreateThumbnail.php',
        'function/function.cbThis.php',
        'function/function.cbTokenizer.php',
        'function/function.cbValidateDate.php'
    ];

    protected readonly ManagedContainerRepository $containers;
    protected readonly PostRepository $posts;
    protected readonly PostPolicy $policy;
    protected readonly int $clientId;

    // Verknüpfte Beiträge des geöffneten Beitrags, siehe relations()
    private ?array $relations = null;

    public function __construct(
        App $app,
        protected readonly ContainerType $type,
        protected readonly array $visible,        # Sichtbare Container für die Navigation
        protected readonly ?PostArea $area = null,  # Geöffneter Container, null nur bei PostStartController
        protected readonly ?Post $post = null       # Geöffneter Beitrag
    )
    {
        parent::__construct($app);

        foreach( self::FUNCTIONS as $file ) {
            include_once C_BACKEND_PATH . $file;
        }

        $this->clientId = (int)$app->permission['clientId'];
        $this->containers = new ManagedContainerRepository($app->pdo, C_TABLEPREFIX, $this->clientId);
        $this->posts = new PostRepository($app->pdo, C_TABLEPREFIX, $this->clientId, $app->access->ugcId());

        if( $area ) {
            $this->policy = new PostPolicy($app->access, $area);
        }
    }

    protected function zone(): string
    {
        return $this->type->value;
    }

    protected function &store(): array
    {
        $_SESSION[$this->zone()] ??= [];

        return $_SESSION[$this->zone()];
    }

    protected function storeKey(): string
    {
        return (string)$this->area->id;
    }

    // Texte der Medien-Einträge weichen teilweise ab, z.B. headline contentNew und mediaNew
    protected function headline(
        string $name
    ): string
    {
        return $this->lang['headline'][$this->zone() . $name];
    }

    // Überschrift der Seiten eines Beitrags
    protected function title(): string
    {
        return $this->post->title ?? $this->lang['untitled'];
    }



    // Bausteine der Seiten ------------------------------------------------------------------------

    protected function page(
        string $template,
        array $data
    ): Response
    {
        return parent::page($template, $data + [
            'area' => $this->area,
            'container' => $this->area?->container,
            'pdo' => $this->app->pdo,
            'post' => $this->post
        ]);
    }

    protected function navigation(): array
    {
        return ContainerNav::build($this->app, $this->type, $this->visible, $this->area?->id, !$this->area && $this->app->param['action'] === 'searchGlobal');
    }

    // Ein Beitrag im Papierkorb hat keine eigenen Reiter
    protected function tabs(
        ?string $active,
        ?int $id = null
    ): array
    {
        $container = '/?'. cbBuildQuery(['container' => $this->area->id]);

        $tabs = [
            $this->tab('overview', $this->url(), $active === 'overview')
                + ( $active === 'overview' ? [] : ['icon' => cbRenderSvg(C_BACKEND_PATH .'img/icon/arrow-left.svg')] )
        ];

        if( $this->post && !$this->post->deleted )
        {
            $tabs[] = $this->tab('content', $this->url(null, $this->post->id), $active === 'content');

            if( $this->relations() ) {
                $tabs[] = $this->tab('relation', $this->url('relation', $this->post->id), $active === 'relation');
            }

            if( $this->hasVersions() ) {
                $tabs[] = $this->tab('versions', $this->url('versions', $this->post->id), $active === 'versions');
            }
        }

        if( $this->canSearch() )
        {
            $tabs[] = $this->tab('search', $this->url('search'), $active === 'search');

            if( $this->searchFields() ) {
                $tabs[] = $this->tab('searchResult', $this->url('searchResult'), $active === 'searchResult');
            }
        }

        if( $this->hasTrash() ) {
            $tabs[] = $this->tab('trash', $this->url('trash'), $active === 'trash');
        }

        if( $this->policy->canManage() )
        {
            $rules = $this->attempt('rules', fn() => $this->containers->hasRules($this->area->id), false);

            foreach( ['fields', 'structure', ...( $rules ? ['rules'] : [] )] as $page ) {
                $tabs[] = $this->tab($page, C_BACKEND_URL . $page . $container, false);
            }
        }

        if( $this->policy->canEditContainer() ) {
            $name = $this->type === ContainerType::Content ? 'Content' : 'Media';
            $tabs[] = $this->tab("edit{$name}Container", C_BACKEND_URL ."settings$name/?". cbBuildQuery(['id' => $this->area->id]), false);
        }

        return $tabs;
    }

    protected function canSearch(): bool
    {
        return $this->policy->canSearch();
    }

    protected function hasTrash(): bool
    {
        return $this->area->usesTrash
            && $this->attempt('hasTrash', fn() => $this->containers->hasDeletedPosts($this->area->id, $this->app->access->ugcId()), false);
    }

    // Verknüpfte Beiträge des geöffneten Beitrags, siehe PostRepository::relations()
    protected function relations(): array
    {
        return $this->relations ??= $this->attempt('relations', fn() => $this->posts->relations($this->post), []);
    }

    // Frühere Versionen bleiben auch dann erreichbar, wenn die Versionierung inzwischen ausgeschaltet ist
    protected function hasVersions(): bool
    {
        return PostVersions::list($this->app, $this->post) !== [];
    }

    // Felder des Beitrags, die der Benutzer in der Maske (edit) oder der Lesen-Ansicht (view) sieht. null = nicht lesbar:
    // Dann nichts anzeigen, eine leere Maske würde den Beitrag beim Speichern leeren.
    protected function savedContent(
        string $mode
    ): ?array
    {
        include_once C_BACKEND_PATH .'function/function.cbContentContainerContent.php';

        return $this->attempt('content', fn() => cbContentContainerContent($this->lang, $this->app->pdo, $this->app->permission, $this->post->id, $mode));
    }



    // Adressen ------------------------------------------------------------------------------------

    protected function baseUrl(): string
    {
        return C_BACKEND_URL . $this->zone() .'/';
    }

    // Seiten ohne eigene ID gehören zum Container
    protected function url(
        ?string $action = null,
        ?int $id = null
    ): string
    {
        return $this->baseUrl() .'?'. cbBuildQuery(array_filter([
            'action' => $action,
            'container' => $id === null ? $this->area?->id : null,
            'id' => $id
        ], fn($value) => $value !== null));
    }

    protected function toPost(): Response
    {
        return $this->redirect(null, $this->post->id);
    }
}
