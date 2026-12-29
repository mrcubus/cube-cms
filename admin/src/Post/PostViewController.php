<?php

namespace Cube\Post;

use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Website\Preview;

/* Beitrag lesen, löschen, wiederherstellen, exportieren. Auch Arbeitskopie und Freigabe stehen auf dieser Seite. */

final class PostViewController extends PostPageController
{
    public function handle(
        Request $request
    ): Response
    {
        return match( $request->action ) {
            'delete', 'deleteFinal' => $this->delete($request),
            'export'                => $this->export($request),
            default                 => $this->show($request)
        };
    }



    // Lesen ---------------------------------------------------------------------------------------

    private function show(
        Request $request
    ): Response
    {
        foreach( ['cbContentView', 'cbPostCheckoutRead', 'cbPostState'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        $post = $this->post;
        $errors = array_column(self::takeNotices('post'. $post->id), 'text');

        $this->app->touch();

        $mayRestore = $post->deleted && $this->policy->canDelete($post);
        $canRestore = $mayRestore && $this->parentIsActive();

        if( $request->post('recover') !== null && $mayRestore && $this->csrf->valid($request, 'recover', $post->id) )
        {
            if( $canRestore ) {
                return $this->restore();
            }

            $errors[] = $this->lang['content']['error'][45];
        }

        // Stand, zu dem die angezeigten Unterschiede einer Arbeitskopie gehören. Vor dem Inhalt lesen, eine Bestätigung
        // ("Trotzdem einchecken") gilt nur für ihn.
        $state = !$post->deleted && cbPostCheckoutRead($this->app->pdo, $this->clientId, $post->id)
            ? $this->attempt('state', fn() => cbPostState($this->app->pdo, $this->clientId, $post->id))
            : null;

        $content = $this->savedContent('view');
        $input = null;

        if( $content === null ) {
            return Response::error(500);
        }

        if( $request->post('approvalAction') !== null && !$post->deleted && $this->csrf->valid($request, 'approval', $post->id) )
        {
            $input = CheckoutInput::fromRequest($request);
            $errors = [...$errors, ...$this->checkoutService($content)->run($input)];

            if( !$errors ) {
                return $this->redirect($input->action === 'checkout' ? 'edit' : null, $post->id);
            }
        }

        $checkout = Checkout::load($this->app, $this->area, $post);
        $panel = new CheckoutPanel($this->app, $this->area, $post, $checkout, $this->policy, $content, $input->excluded ?? [], $state);

        [$deleteAction, $deleteBlocked] = $this->deletion();

        return $this->page('contentView.php', $this->controls($checkout, $canRestore, $deleteAction) + [
            'h1' => $this->title(),
            'toptabs' => $this->tabs($post->deleted ? 'trash' : 'content'),
            'errors' => $errors,
            'content' => $content,
            'checkout' => $checkout,
            'panel' => $panel,
            'comment' => $errors ? $input?->comment : null,
            'canEdit' => $this->policy->canEdit(),
            'canUnlock' => $this->policy->canUnlock(),
            'canRestore' => $canRestore,
            'deleteAction' => $deleteAction,
            'deleteBlocked' => $deleteBlocked
        ]);
    }

    private function checkoutService(
        array $content
    ): CheckoutService
    {
        return new CheckoutService($this->app, $this->area, $this->posts, $this->policy, $this->post, $content);
    }

    // Knöpfe und Tastenkürzel über dem Beitrag
    private function controls(
        Checkout $checkout,
        bool $canRestore,
        ?string $deleteAction
    ): array
    {
        $post = $this->post;
        $buttons = [];

        if( $canRestore ) {
            $buttons[] = ['dataSubmit' => 'formRecover', 'ghost' => true] + $this->button('recover', 'white');
        }

        if( $deleteAction ) {
            $buttons[] = ['dataModal' => $deleteAction === 'delete' ? 'lightboxDelete' : 'lightboxDeleteFinal', 'ghost' => !$post->deleted]
                + $this->button($post->deleted ? 'deleteFinal' : 'delete', 'red');
        }

        if( $post->deleted ) {
            return ['buttons' => $buttons, 'script' => null];
        }

        foreach( array_keys(( new PostExport($this->app, $this->area) )->formats()) as $format ) {
            $buttons[] = ['ghost' => true] + $this->button('export', 'white', $this->baseUrl() .'?'. cbBuildQuery(['action' => 'export', 'id' => $post->id, 'type' => $format]));
        }

        if( $post->workflow !== 'private' && ( $post->templateId !== null || $this->area->container['defaultTemplate'] !== null ) ) {
            $buttons[] = ['target' => '_blank'] + $this->button('preview', 'white', $this->previewUrl());
        }

        [$editButtons, $script] = $this->editControls($checkout);

        return ['buttons' => [...$buttons, ...$editButtons], 'script' => $script];
    }

    // Bearbeiten oder, falls erforderlich, auschecken, verwerfen und einchecken. Rückgabe: [Knöpfe, Tastenkürzel]
    private function editControls(
        Checkout $checkout
    ): array
    {
        if( !$this->policy->canEdit() ) {
            return [[], null];
        }

        $editUrl = $this->url('edit', $this->post->id);

        if( !$this->area->requiresCheckout ) {
            return [[$this->button('edit', 'blue', $editUrl, 'pencil')], cbShortcut('e', $editUrl)];
        }

        // Nur anbieten, wenn der Workflow das Einchecken danach auch erlaubt
        if( !$checkout->copy ) {
            return $checkout->canCheckIn
                ? [[['dataSubmit' => 'formApprovalCheckout'] + $this->checkoutButton('checkout', 'blue', icon: 'pencil')], cbShortcutSubmit('e', 'formApprovalCheckout')]
                : [[], null];
        }

        if( !$checkout->isEditing() ) {
            return [[], null];
        }

        $buttons = [
            ['dataSubmit' => 'formApprovalDiscard', 'ghost' => true] + $this->checkoutButton('discard', 'red'),
            $this->checkoutButton('edit', 'white', $editUrl, 'pencil')
        ];

        if( $checkout->canCheckIn && $checkout->copy['data'] !== null ) {
            $buttons[] = ['dataSubmit' => 'formApprovalCheckin'] + $this->checkoutButton('checkin', 'green', icon: 'check');
        }

        return [$buttons, cbShortcut('e', $editUrl)];
    }

    private function checkoutButton(
        string $text,
        string $color,
        string $url = 'javascript:;',
        ?string $icon = null
    ): array
    {
        return ['name' => cbHtml($this->lang['checkout']['button'][$text])] + $this->button('edit', $color, $url, $icon);
    }

    // Der Schlüssel gilt nur für diesen Beitrag und die Sitzung des Benutzers
    private function previewUrl(): string
    {
        $permission = $this->app->permission;

        return C_FRONTEND_URL .'?'. cbBuildQuery([
            'client' => $permission['clientId'],
            'hash' => Preview::hash($this->post->id, $permission['clientId'], $_SESSION['sessionId'], $permission['previewKey']),
            'id' => $this->post->id
        ]);
    }



    // Löschen und wiederherstellen ----------------------------------------------------------------

    // Was bietet die Seite an? Rückgabe: [Aktion oder null = nichts, wegen Unter-Beiträgen gesperrt?]
    private function deletion(): array
    {
        $children = $this->policy->canDelete($this->post) ? $this->attempt('children', fn() => $this->posts->children($this->post->id)) : null;

        if( $children === null ) {
            return [null, false];
        }

        // Im Papierkorb zählen auch Unter-Beiträge, die schon dort liegen
        return $this->area->usesTrash && !$this->post->deleted
            ? ['delete', $children['active'] > 0]
            : ['deleteFinal', $children['all'] > 0];
    }

    private function delete(
        Request $request
    ): Response
    {
        $action = $request->action;
        [$allowed, $blocked] = $this->deletion();

        if( $action !== $allowed || $blocked || !$this->csrf->valid($request, $action, $this->post->id) ) {
            return $this->toPost();
        }

        $this->app->touch();

        $deleted = $action === 'delete'
            ? $this->attempt('delete', function(): bool { $this->posts->moveToTrash($this->post->id); return true; }, false)
            : ( new PostService($this->app, $this->area, $this->posts) )->deleteFinal($this->post);

        if( !$deleted ) {
            return $this->failed();
        }

        // Der Papierkorb leitet selbst zur Übersicht weiter, wenn er leer ist
        return $this->redirect($action === 'deleteFinal' && $this->area->usesTrash ? 'trash' : null);
    }

    private function restore(): Response
    {
        return $this->attempt('restore', function(): bool { $this->posts->restore($this->post->id); return true; }, false)
            ? $this->toPost()
            : $this->failed();
    }

    private function failed(): Response
    {
        self::notify('post'. $this->post->id, false, $this->lang['content']['error'][50]);

        return $this->toPost();
    }

    // Wiederherstellen geht nur, wenn der übergeordnete Beitrag nicht selbst im Papierkorb liegt
    private function parentIsActive(): bool
    {
        return $this->post->parentId === null
            || $this->attempt('parent', fn() => $this->posts->isActive($this->post->parentId), false);
    }



    private function export(
        Request $request
    ): Response
    {
        $export = new PostExport($this->app, $this->area);

        if( $this->post->deleted || !isset($export->formats()[$request->param['type'] ?? '']) ) {
            return $this->toPost();
        }

        $this->app->touch();

        return $export->post($this->post) ?? $this->toPost();
    }
}
