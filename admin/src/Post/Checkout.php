<?php

namespace Cube\Post;

use Cube\App;

/* Arbeitskopie und offene Freigabe-Anfrage eines Beitrags, wie sie gerade in der Datenbank stehen */

// Bei "Auschecken erforderlich" wird nur die Arbeitskopie bearbeitet, das Einchecken übernimmt sie in den Beitrag. Eine
// Freigabe-Anfrage gibt es auch ohne Arbeitskopie: Dann geht es nur um einen neuen Status.
final class Checkout
{
    private function __construct(
        public readonly ?array $copy,      # cbPostCheckoutRead(), null = nicht ausgecheckt
        public readonly ?array $request,   # cbApprovalRequestRead(), null = keine offene Anfrage
        public readonly ?array $approval,  # cbApprovalState() zur Anfrage
        public readonly bool $isOwn,        # Eigene Arbeitskopie
        public readonly bool $isRequester,  # Eigene Anfrage
        public readonly bool $canCheckIn    # Erlaubt der Workflow das Einchecken, direkt oder mit Freigabe?
    ) {}

    public static function load(
        App $app,
        PostArea $area,
        Post $post
    ): self
    {
        foreach( ['cbApprovalRequestRead', 'cbApprovalState', 'cbPostCheckoutRead', 'cbWorkflowForContainer'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        // Im Papierkorb ruht alles
        if( $post->deleted ) {
            return new self(null, null, null, false, false, false);
        }

        $clientId = (int)$app->permission['clientId'];
        $ugcId = $app->access->ugcId();

        $copy = cbPostCheckoutRead($app->pdo, $clientId, $post->id) ?: null;
        $request = cbApprovalRequestRead($app->pdo, $clientId, $post->id) ?: null;
        $workflow = $area->requiresCheckout ? cbWorkflowForContainer($app->pdo, $app->permission, $area->id) : null;

        return new self(
            $copy,
            $request,
            $request ? cbApprovalState($app->pdo, $app->lang, $app->permission, $request) : null,
            $copy && (int)$copy['checkedOutBy'] === $ugcId,
            $request && (int)$request['requestedBy'] === $ugcId,
            (int)( $workflow['transitions']['checkin'] ?? 0 ) !== 0
        );
    }

    // Eigene Arbeitskopie, die noch nicht eingereicht ist
    public function isEditing(): bool
    {
        return $this->isOwn && $this->copy['status'] === 'open';
    }

    public function copyId(): ?int
    {
        return $this->copy ? (int)$this->copy['id'] : null;
    }

    // Arbeitskopie, um die es in der Anfrage geht. null = nur ein neuer Status
    public function requestCopyId(): ?int
    {
        return empty($this->request['checkoutId']) ? null : (int)$this->request['checkoutId'];
    }

    // Geht es in der Anfrage um die vorhandene Arbeitskopie?
    public function requestsCopy(): bool
    {
        return $this->copy !== null && $this->requestCopyId() === $this->copyId();
    }

    public function canDecide(): bool
    {
        return !empty($this->approval['canDecide']);
    }
}
