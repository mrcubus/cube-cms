<?php

namespace Cube\Post;

use Cube\Http\Request;
use Cube\Http\Response;

/* Verknüpfte Beiträge und frühere Versionen eines Beitrags */

final class PostVersionController extends PostPageController
{
    public function handle(
        Request $request
    ): Response
    {
        if( $request->action === 'relation' ) {
            return $this->showRelations();
        }

        if( $this->post->deleted || !$this->hasVersions() ) {
            return $this->toPost();
        }

        $this->app->touch();

        return $request->action === 'version'
            ? $this->show((int)( $request->param['version'] ?? 0 ))
            : $this->page('contentVersions.php', [
                'h1' => $this->title(),
                'toptabs' => $this->tabs('versions'),
                'versions' => PostVersions::list($this->app, $this->post)
            ]);
    }

    private function showRelations(): Response
    {
        if( !$this->relations() ) {
            return $this->toPost();
        }

        $this->app->touch();

        return $this->page('contentRelation.php', [
            'h1' => $this->title(),
            'toptabs' => $this->tabs('relation'),
            'relations' => $this->relations(),
            'access' => $this->app->access
        ]);
    }

    // Aktueller Beitrag mit den Unterschieden zu einer Version
    private function show(
        int $number
    ): Response
    {
        $versions = new PostVersions($this->app, $this->area, $this->post);
        $version = $versions->find($number);

        if( !$version ) {
            return $this->redirect('versions', $this->post->id);
        }

        include_once C_BACKEND_PATH .'function/function.cbContentView.php';

        $content = $this->savedContent('view');

        if( $content === null ) {
            return Response::error(500);
        }

        [$canRestore, $notice] = $this->restoring();

        // Dieselbe Darstellung wie bei Arbeitskopien, nur mit passenden Bezeichnungen
        $lang = $this->lang;
        $lang['checkout']['change'] = array_replace_recursive($lang['checkout']['change'], $lang['content']['version']['change']);

        return $this->page('contentVersion.php', [
            'h1' => $this->title(),
            'toptabs' => $this->tabs('versions'),
            'buttons' => $canRestore ? [$this->button('recover', 'blue', $this->baseUrl() .'?'. cbBuildQuery(['action' => 'edit', 'id' => $this->post->id, 'version' => $number]))] : [],
            'version' => $version,
            'versionLang' => $lang,
            'versionLost' => $versions->lost($version, $this->policy->canManage()),
            'changes' => $versions->changes($version, $content),
            'content' => $content,
            'notice' => $notice
        ]);
    }

    // Wiederherstellen darf, wer bearbeiten darf. Bei "Auschecken erforderlich" geht es nur in der eigenen Arbeitskopie.
    // Rückgabe: [erlaubt?, Hinweis dazu]
    private function restoring(): array
    {
        if( !$this->policy->canEdit() ) {
            return [false, null];
        }

        $texts = $this->lang['content']['version'];

        if( !$this->area->requiresCheckout ) {
            return [true, $texts['restoreHint']];
        }

        $checkout = Checkout::load($this->app, $this->area, $this->post);

        return $checkout->isEditing()
            ? [true, $texts[$checkout->copy['data'] === null ? 'restoreHint' : 'restoreCopy']]
            : [false, $texts['restoreCheckout']];
    }
}
