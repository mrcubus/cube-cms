<?php

namespace Cube\Post;

use cbPostConflictException;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Http\UploadLimit;

/* Beitrag anlegen und bearbeiten */

final class PostFormController extends PostPageController
{
    public function handle(
        Request $request
    ): Response
    {
        foreach( ['cbContentEdit', 'cbPostCheckoutRead', 'cbPostState'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        return $this->post ? $this->edit($request) : $this->create($request);
    }

    private function create(
        Request $request
    ): Response
    {
        if( !$this->policy->canCreate() ) {
            return $this->redirect();
        }

        $this->app->touch();

        // Ohne Struktur oder Workflow erklärt die Seite nur, was fehlt
        $canSave = $this->area->structure['edit'] !== null && $this->area->hasWorkflow;
        $postId = null;
        $content = [];
        $errors = $request->isIncomplete() ? [UploadLimit::lost($this->lang)] : null;

        if( $request->isSubmitted() )
        {
            if( !$canSave || !$this->csrf->valid($request, 'new', $this->area->id) ) {
                return $this->redirect('new');
            }

            $input = $request->postArray('content');

            // Neue Beiträge haben noch keine ID, eine Zahl gehörte zu einem anderen
            if( is_int(key($input)) ) {
                return $this->redirect('new');
            }

            $service = $this->service();
            $result = $service->validate($input, $request->files('content'));
            $errors = $result['error'];

            if( !$errors )
            {
                $id = $service->create($result);

                if( $id !== null ) {
                    return $this->redirect(null, $id);
                }

                $errors = [$this->lang['content']['error'][49]];
            }

            $content = $result['data'];
            $postId = key($content);
        }

        return $this->form($this->url(), $canSave, [
            'h1' => $this->headline('New'),
            'toptabs' => $this->tabs(null),
            'errors' => $errors,
            'formUrl' => $this->url('new'),
            'postId' => $postId,
            'content' => $content,
            'path' => 'new-'. bin2hex(random_bytes(5))  # Name der Eingabefelder, solange es keine ID gibt
        ]);
    }

    private function edit(
        Request $request
    ): Response
    {
        $post = $this->post;

        if( !$this->policy->canEdit() || $post->deleted ) {
            return $this->toPost();
        }

        // Auschecken erforderlich: Bearbeitet wird nur die eigene, offene Arbeitskopie
        $copy = null;

        if( $this->area->requiresCheckout )
        {
            $copy = cbPostCheckoutRead($this->app->pdo, $this->clientId, $post->id);

            if( !$copy || $copy['status'] !== 'open' || (int)$copy['checkedOutBy'] !== $this->app->access->ugcId() ) {
                return $this->toPost();
            }
        }

        $this->app->touch();

        $canSave = $this->area->hasWritableField();
        $back = $this->url(null, $post->id);

        if( $request->isSubmitted() && $canSave ) {
            $data = $this->submit($request, $copy);
        } else {
            $data = $this->open($request, $copy, $canSave);
        }

        if( $data instanceof Response ) {
            return $data;
        }

        return $this->form($back, $canSave, $data + [
            'h1' => $this->title(),
            'toptabs' => $this->tabs('content'),
            'formUrl' => $this->url('edit', $post->id),
            'postId' => $post->id,
            'path' => (string)$post->id,
            'isCopy' => $copy !== null
        ]);
    }

    // Maske mit dem gespeicherten Beitrag, der Arbeitskopie oder einer früheren Version öffnen
    private function open(
        Request $request,
        ?array $copy,
        bool $canSave
    ): Response|array
    {
        // Vor dem Inhalt lesen: Eine Änderung dazwischen führt dann höchstens zu einer überflüssigen Meldung, wird aber
        // nicht übersehen. Ohne Stand meldet das Speichern einen Konflikt.
        $state = $this->attempt('state', fn() => cbPostState($this->app->pdo, $this->clientId, $this->post->id));
        $saved = $content = $this->savedContent('edit');

        if( $saved === null ) {
            return Response::error(500);
        }

        $data = ['errors' => $request->isIncomplete() ? [UploadLimit::lost($this->lang)] : null, 'state' => $state];

        if( $copy && $copy['data'] !== null && $this->area->structure['edit'] !== null ) {
            $content = $this->service()->restoreForm($this->post, $copy, $content)['content'];
        }

        if( isset($request->param['version']) )
        {
            $versions = new PostVersions($this->app, $this->area, $this->post);
            $version = $canSave ? $versions->find((int)$request->param['version']) : null;

            if( !$version ) {
                return $this->redirect('versions', $this->post->id);
            }

            $form = $versions->form($version, $saved, $content, $this->service(), $this->policy->canManage());
            $content = $form['content'];
            $data = ['errors' => $form['error'], 'version' => $version, 'versionLost' => $form['lost']] + $data;
        }

        return $data + ['content' => [$this->post->id => $content]];
    }

    private function submit(
        Request $request,
        ?array $copy
    ): Response|array
    {
        if( !$this->csrf->valid($request, 'edit', $this->post->id) ) {
            return $this->redirect('edit', $this->post->id);
        }

        // Stand beim Öffnen der Maske, er bleibt auch nach einem Eingabefehler erhalten. "Trotzdem speichern" schickt den
        // Stand mit, der beim Hinweis auf die fremde Änderung angezeigt wurde.
        $state = $request->post('stateAccept') ?? $request->post('state');
        $state = is_string($state) ? $state : null;

        // Nur Angaben zu diesem Beitrag
        $input = $request->postArray('content')[$this->post->id] ?? null;
        $input = [$this->post->id => is_array($input) ? $input : []];
        $files = $request->files('content');

        $service = $this->service();
        $result = $service->validate($input, $files);
        $errors = $result['error'];
        $conflict = null;

        if( !$errors )
        {
            try {
                $error = $copy
                    ? $service->saveCopy((int)$copy['id'], $input, $files, $state)
                    : $service->save($this->post, $result, $files, $state, $request->post('newVersion') !== null);

                if( $error === null ) {
                    return $this->toPost();
                }

                $errors = [$error];

            } catch( cbPostConflictException $e ) {
                $conflict = $service->conflict($this->post, $state, $e, $result['data'][$this->post->id] ?? []);
                $errors = [$conflict['message']];
            }
        }

        return ['errors' => $errors, 'state' => $state, 'conflict' => $conflict, 'content' => $result['data']];
    }

    private function form(
        string $back,  # Adresse beim Abbrechen
        bool $canSave,
        array $data
    ): Response
    {
        $isCopy = $data['isCopy'] ?? false;

        $buttons = [
            ['ghost' => true, 'leave' => true, 'unsaved' => !empty($data['version'])] + $this->button('cancel', 'white', $back)
        ];

        if( $canSave ) {
            $buttons[] = ['dataSubmit' => 'formSubmit']
                + ( $isCopy ? ['name' => cbHtml($this->lang['checkout']['button']['save'])] : [] )
                + $this->button('save', 'green', icon: 'check');
        }

        return $this->page('contentEdit.php', $data + [
            'buttons' => $buttons,
            'script' => cbShortcut('Escape', $back) . cbShortcutSave('formSubmit'),
            'conflict' => null,
            'isCopy' => $isCopy,
            'state' => null,
            'version' => null,
            'versionLost' => []
        ]);
    }

    private function service(): PostService
    {
        return new PostService($this->app, $this->area, $this->posts);
    }
}
