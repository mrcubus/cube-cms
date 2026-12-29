<?php

namespace Cube\Post;

use cbPostConflictException;
use Cube\App;
use Cube\Cache\CacheCleaner;
use PDOException;

/* Auschecken, Einchecken und Freigabe eines Beitrags */

// Einchecken und die letzte Zustimmung übernehmen die Arbeitskopie nur, wenn der Beitrag noch den Stand hat, auf dem sie
// beruht. Sonst gingen fremde Änderungen verloren. Jede Aktion läuft allein: run() sperrt den Beitrag so lange.
final class CheckoutService
{
    public function __construct(
        private readonly App $app,
        private readonly PostArea $area,
        private readonly PostRepository $posts,
        private readonly PostPolicy $policy,
        private readonly Post $post,
        private readonly array $content  # Lesbare Felder des veröffentlichten Beitrags
    )
    {
        foreach( ['cbApprovalDecide', 'cbApprovalFinish', 'cbApprovalLock', 'cbApprovalRequestCreate', 'cbApprovalState', 'cbContentWorkflowField', 'cbPostCheckoutExclude', 'cbPostSave', 'cbPostVersion', 'cbWorkflowForContainer', 'cbWorkflowTransitionName'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }
    }

    // Aktion ausführen. Rückgabe: Fehlermeldungen, leer = erledigt
    public function run(
        CheckoutInput $input
    ): array
    {
        // Sperren, bevor der Stand gelesen wird: Bis eine freigegebene Änderung übernommen ist, darf sich nichts ändern
        if( !cbApprovalLock($this->app->pdo, $this->post->id) ) {
            return [$this->app->lang['approval']['error']['busy']];
        }

        try {
            return $this->act($input, Checkout::load($this->app, $this->area, $this->post));
        } finally {
            cbApprovalUnlock($this->app->pdo, $this->post->id);
        }
    }

    private function act(
        CheckoutInput $input,
        Checkout $checkout
    ): array
    {
        $request = $checkout->request;

        // Nicht (mehr) erlaubt, z.B. weil inzwischen jemand anderes entschieden hat
        $notAllowed = [$this->app->lang['approval']['error']['action']];

        switch( $input->action )
        {
            case 'checkout':
                return $this->area->requiresCheckout && $checkout->canCheckIn && $this->policy->canEdit() && !$checkout->copy
                    ? $this->checkOut()
                    : $notAllowed;

            case 'checkin':
                return $checkout->isEditing() ? $this->checkIn($input, $checkout) : $notAllowed;

            case 'discard':
                return $checkout->isEditing() ? $this->finish(null, null, $checkout->copyId(), 'discarded') : $notAllowed;

            // Die Arbeitskopie lässt sich danach wieder bearbeiten
            case 'withdraw':
                return $checkout->isRequester ? $this->finish((int)$request['id'], 'withdrawn', $checkout->requestCopyId(), 'open') : $notAllowed;

            // Sperre aufheben: Die Anfrage ist zurückgezogen, die Arbeitskopie verworfen
            case 'unlock':
                return $this->policy->canUnlock() && ( $checkout->copy || $request )
                    ? $this->finish($request ? (int)$request['id'] : null, 'withdrawn', $checkout->copyId(), 'discarded')
                    : $notAllowed;

            case 'approve':
            case 'reject':
            case 'return':
                return $request ? $this->decide($input, $checkout) : $notAllowed;
        }

        return $notAllowed;
    }

    private function finish(
        ?int $requestId,
        ?string $requestStatus,
        ?int $copyId,
        ?string $copyStatus
    ): array
    {
        return cbApprovalFinish($this->app->pdo, $this->app->permission, $requestId, $requestStatus, $copyId, $copyStatus)
            ? []
            : [$this->app->lang['checkout']['error']['save']];
    }



    // Auschecken und Einchecken -------------------------------------------------------------------

    private function checkOut(): array
    {
        try {
            $this->posts->checkOut($this->post, $this->app->access->userId());

            return [];
        } catch( PDOException $e ) {
            // Doppelter Schlüssel: Jemand anderes hat gerade ausgecheckt
            error_log('PDO error CheckoutService checkOut: '. $e->getMessage());
            return [$this->app->lang['checkout']['error']['locked']];
        }
    }

    // Arbeitskopie übernehmen oder zur Freigabe einreichen
    private function checkIn(
        CheckoutInput $input,
        Checkout $checkout
    ): array
    {
        $texts = $this->app->lang['checkout']['error'];

        if( $checkout->copy['data'] === null ) {
            return [$texts['empty']];
        }

        // Abgewählte Änderungen weglassen
        $selection = $this->select($checkout, $input->excluded);

        if( $selection['errors'] ) {
            return $selection['errors'];
        }

        $result = $selection['result'];

        if( $result['error'] ) {
            return [$texts['invalid']];
        }

        // Was verlangt der Workflow? 0 = nicht erlaubt, 1 = direkt, 2 = mit Freigabe
        $workflow = cbWorkflowForContainer($this->app->pdo, $this->app->permission, $this->area->id);
        $from = $this->post->workflow;
        $to = cbContentWorkflowField($result['data'], key($result['data']), $this->area->fields)['status'] ?? $from;
        $transition = $to !== $from ? cbWorkflowTransitionName($from, $to) : null;

        $statusMode = $transition === null ? 1 : (int)( $workflow['transitions'][$transition] ?? 0 );
        $checkInMode = (int)( $workflow['transitions']['checkin'] ?? 0 );

        if( $statusMode === 0 || $checkInMode === 0 ) {
            return [$texts['notAllowed']];
        }

        $withApproval = $statusMode === 2 || $checkInMode === 2;
        $copyId = $checkout->copyId();

        // Gespeichert wird die Auswahl erst beim erfolgreichen Einchecken: Prüfer und Verlauf enthalten dann genau die
        // übernommene Fassung, und der bestätigte Stand wird bei der Freigabe nicht noch einmal gemeldet
        $saveSelection = function() use ( $selection, $input, $copyId ): void {
            if( $selection['data'] !== null || $input->stateAccept !== null ) {
                $this->posts->updateCopy($copyId, $selection['data'], $input->stateAccept);
            }
        };

        // Einreichen: Der Beitrag bleibt unverändert
        $submit = function() use ( $workflow, $statusMode, $transition, $from, $to, $copyId, $saveSelection ): int|false
        {
            $saveSelection();

            if( !cbApprovalFinish($this->app->pdo, $this->app->permission, null, null, $copyId, 'submitted') ) {
                return false;
            }

            $requested = $statusMode === 2 ? $transition : 'checkin';

            return cbApprovalRequestCreate($this->app->pdo, $this->app->permission, $this->post->id, $copyId, (int)$workflow['approvals'][$requested], $requested, $from, $to);
        };

        // Beitrag speichern und Arbeitskopie abschließen gehören zusammen: Bei einem Fehler bleibt beides, wie es war
        $apply = function() use ( $result, $copyId, $saveSelection ): int|false
        {
            if( !$this->savePost($result['data']) ) {
                return false;
            }

            $saveSelection();

            return cbApprovalFinish($this->app->pdo, $this->app->permission, null, null, $copyId, 'applied') ? $this->post->id : false;
        };

        try {
            $saved = cbPostSaveIfUnchanged($this->app->pdo, (int)$this->app->permission['clientId'], $this->post->id, $input->stateAccept ?? $checkout->copy['state'], $withApproval ? $submit : $apply);

            return $saved === false ? [$texts[$withApproval ? 'save' : 'checkin']] : [];
        } catch( cbPostConflictException ) {
            return [$texts['conflict']];
        }
    }

    // Arbeitskopie ohne die abgewählten Felder, siehe cbPostCheckoutExclude()
    private function select(
        Checkout $checkout,
        array $excluded,
        ?string $approvedStatus = null
    ): array
    {
        return cbPostCheckoutExclude($this->app->lang, $this->app->pdo, $this->app->permission, $this->app->param, $checkout->copy, $this->content, $excluded, $this->area->structure, $this->area->fields, $this->area->container, $approvedStatus);
    }

    // Geprüfte Arbeitskopie in den Beitrag übernehmen, wie beim Speichern der Maske
    private function savePost(
        array $data
    ): bool
    {
        $param = ['action' => 'edit', 'id' => $this->post->id] + $this->app->param;

        return cbPostVersionSave($this->app->pdo, $this->app->permission, $this->area->container, $this->post->id, null,
            fn() => cbPostSave($this->app->pdo, $this->app->permission, $this->app->lang, $param, $data, [], $this->area->structure['edit'], $this->area->fields, $this->area->container, $this->area->type->value)
        ) !== false;
    }



    // Freigabe ------------------------------------------------------------------------------------

    // Zustimmen, ablehnen oder zur Überarbeitung zurückgeben
    private function decide(
        CheckoutInput $input,
        Checkout $checkout
    ): array
    {
        $texts = $this->app->lang['approval']['error'];

        // Ablehnen und zurückgeben nur mit Begründung
        if( $input->action !== 'approve' && $checkout->canDecide() && trim((string)$input->comment) === '' ) {
            return [$texts['comment']];
        }

        ['errors' => $errors, 'fields' => $excluded] = $input->action === 'approve' && $checkout->canDecide() && $checkout->requestsCopy()
            ? $this->excludeFields($input, $checkout)
            : ['errors' => [], 'fields' => []];

        if( $errors ) {
            return $errors;
        }

        $allExcluded = [];  # Füllt cbApprovalDecide() mit den Feldern, die ein Prüfer dieser oder einer früheren Stufe abgewählt hat
        $applyFailed = false;

        // Letzte Zustimmung: läuft in derselben Transaktion, bei einem Fehler wird auch die Zustimmung nicht gespeichert
        $apply = function() use ( $input, $checkout, &$allExcluded, &$applyFailed ): bool
        {
            $applyFailed = true;
            $applyFailed = !$this->applyRequest($checkout, $input->stateAccept, array_keys($allExcluded));

            return !$applyFailed;
        };

        try {
            $outcome = cbApprovalDecide($this->app->pdo, $this->app->lang, $this->app->permission, $checkout->request, $input->action, $input->comment, $excluded, $allExcluded, $apply);

            return $outcome === false ? [$texts[$applyFailed ? 'apply' : 'decide']] : [];
        } catch( cbPostConflictException ) {
            return [$texts['conflict']];
        }
    }

    // Beim Zustimmen lassen sich einzelne Änderungen abwählen. Geprüft wird die Auswahl zusammen mit den Feldern, die andere
    // schon abgewählt haben. Der beantragte Status ist nicht abwählbar, genau über ihn wird entschieden.
    // Rückgabe: ['errors' => Meldungen, 'fields' => [Feld-ID => Bezeichnung]]
    private function excludeFields(
        CheckoutInput $input,
        Checkout $checkout
    ): array
    {
        $fields = $this->area->fields['view'];
        $excluded = array_filter($input->excluded, fn(int $id) => ( $fields[$id]['fieldname'] ?? 'workflow' ) !== 'workflow');

        if( !$excluded ) {
            return ['errors' => [], 'fields' => []];
        }

        $before = array_keys($checkout->approval['excluded']);
        $selection = $this->select($checkout, array_unique([...$before, ...$excluded]), $checkout->request['toStatus']);

        $new = array_diff($selection['reset'], $before);

        return ['errors' => $selection['errors'], 'fields' => array_combine($new, array_map(fn(int $id) => $fields[$id]['label'], $new))];
    }

    // Freigegebene Änderung übernehmen und die Anfrage abschließen
    private function applyRequest(
        Checkout $checkout,
        ?string $stateAccept,
        array $excluded
    ): bool
    {
        $copyId = $checkout->requestCopyId();
        $status = $checkout->request['toStatus'];

        if( $copyId === null ) {
            $applied = $status !== null && $this->applyStatus($status);
        }
        else
        {
            // Wirft cbPostConflictException, dann wird auch die Zustimmung zurückgenommen. Die Transaktion hat schon gelesen,
            // das schadet nicht: Verglichen wird der neueste Stand, und nur wenn er noch der erwartete ist, hat sich auch
            // seit dem Lesen nichts geändert.
            cbPostStateRequire($this->app->pdo, (int)$this->app->permission['clientId'], $this->post->id, $stateAccept ?? $checkout->copy['state'] ?? null);

            $applied = $checkout->requestsCopy() && $this->applyCopy($checkout, $excluded, $status);
        }

        return $applied && cbApprovalFinish($this->app->pdo, $this->app->permission, (int)$checkout->request['id'], 'approved', $copyId, $copyId === null ? null : 'applied');
    }

    private function applyCopy(
        Checkout $checkout,
        array $excluded,
        ?string $status
    ): bool
    {
        $selection = $this->select($checkout, $excluded, $status);

        return !$selection['errors'] && !$selection['result']['error'] && $this->savePost($selection['result']['data']);
    }

    // Nur der Status ändert sich, der Inhalt ist schon gespeichert
    private function applyStatus(
        string $status
    ): bool
    {
        try {
            return cbPostVersionSave($this->app->pdo, $this->app->permission, $this->area->container, $this->post->id, null,
                fn() => cbTransaction($this->app->pdo, function() use ( $status ): bool
                {
                    $this->posts->setStatus($this->post->id, $status);

                    if( $this->area->container['cachedrop'] === 'forced' ) {
                        cbTransactionAfterCommit(fn() => ( new CacheCleaner($this->app->pdo, C_TABLEPREFIX, C_CACHE_PATH, (int)$this->app->permission['clientId']) )->post($this->post->id));
                    }

                    return true;
                })
            );
        } catch( PDOException $e ) {
            error_log('PDO error CheckoutService applyStatus: '. $e->getMessage());
            return false;
        }
    }
}
