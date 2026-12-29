<?php

namespace Cube\Post;

use Cube\App;

/* Hinweise zu Arbeitskopie und Freigabe in der Lesen-Ansicht */

final class CheckoutPanel
{
    // Unterschiede zwischen Arbeitskopie und Beitrag, null = keine Kopie oder der Benutzer darf sie nicht sehen
    public readonly ?array $changes;

    // Der Beitrag weicht von dem Stand ab, auf dem die Arbeitskopie beruht. null = kein Hinweis
    // ['state' => Stand, 'unknown' => Stand der Kopie unbekannt?, 'accept' => Darf die Person trotzdem übernehmen?, 'date', 'name']
    public readonly ?array $conflict;

    // Zur Überarbeitung zurückgegeben: ['comment', 'created', 'name'], null = nein oder jemand anderes hat eingereicht
    public readonly ?array $returned;

    // Darf der Benutzer seine Arbeitskopie einchecken?
    private readonly bool $mayCheckIn;

    public function __construct(
        private readonly App $app,
        private readonly PostArea $area,
        private readonly Post $post,
        private readonly Checkout $checkout,
        PostPolicy $policy,
        array $content,   # Lesbare Felder des Beitrags
        array $excluded,  # Felder ohne Häkchen: Nach einem Fehler bleibt die Auswahl erhalten
        ?string $state    # Stand des Beitrags, der zu $content gehört
    )
    {
        foreach( ['cbApprovalReturnRead', 'cbPostChanges', 'cbPostCheckoutValidate', 'cbPostState'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }

        $this->mayCheckIn = $checkout->isEditing() && $policy->canEdit() && $checkout->canCheckIn;
        $this->changes = $this->seesChanges() ? $this->changes($content, $excluded) : null;
        $this->conflict = $this->conflict($state);
        $this->returned = $this->returned();
    }

    // Unterschiede sehen die Person, die ausgecheckt oder eingereicht hat, und die Prüfer der aktuellen Stufe
    private function seesChanges(): bool
    {
        return isset($this->checkout->copy['data'])
            && $this->area->structure['all'] !== null
            && ( $this->checkout->isOwn || $this->checkout->isRequester || isset($this->checkout->approval['candidates'][$this->app->access->userId()]) );
    }

    // Je geändertem Feld die Angaben für cbContentView(), dazu das Häkchen "Übernehmen" oder wer das Feld abgewählt hat
    private function changes(
        array $content,
        array $excluded
    ): array
    {
        $checkout = $this->checkout;
        $fields = $this->area->fields;
        $structure = $this->area->structure;

        $new = cbPostCheckoutValidate($this->app->lang, $this->app->pdo, $this->app->permission, $this->app->param, $checkout->copy, $structure['edit'], $structure['all'], $fields, $this->area->container, $checkout->request['toStatus'] ?? null);
        $changes = cbPostChanges($this->app->lang, $this->app->pdo, $this->app->permission, $content, $new['data'][$this->post->id] ?? [], $fields['view'], $structure['view']);

        foreach( array_keys($changes) as $id )
        {
            $form = null;

            if( $this->mayCheckIn ) {
                $form = 'formApprovalCheckin';
            }
            elseif( $checkout->requestsCopy() )
            {
                if( isset($checkout->approval['excluded'][$id]) ) {
                    $changes[$id]['excludedBy'] = $checkout->approval['excluded'][$id]['name'];
                }

                // Über den beantragten Status wird entschieden, er ist nicht abwählbar
                elseif( $checkout->canDecide() && $fields['view'][$id]['fieldname'] !== 'workflow' && isset($fields['edit'][$id]) ) {
                    $form = 'formApprovalDecide';
                }
            }

            if( $form ) {
                $changes[$id]['take'] = !in_array((int)$id, $excluded, true);
                $changes[$id]['takeForm'] = $form;
            }
        }

        return $changes;
    }

    private function conflict(
        ?string $state
    ): ?array
    {
        $checkout = $this->checkout;

        if( $this->changes === null || $state === null || cbPostStateSame($checkout->copy['state'], $state) ) {
            return null;
        }

        $unknown = $checkout->copy['state'] === null;

        return [
            'state' => $state,
            'unknown' => $unknown,
            'accept' => $checkout->request
                ? $checkout->canDecide() && $checkout->requestsCopy() && (int)$checkout->request['stepNumber'] >= $checkout->approval['stepCount']
                : $this->mayCheckIn
        ] + ( $unknown ? [] : cbPostChangedBy($this->app->pdo, $this->app->permission, $this->post->id, $checkout->copy['state'], $state) );
    }

    private function returned(): ?array
    {
        $checkout = $this->checkout;

        if( $this->post->deleted || $checkout->request || ( $checkout->copy && !$checkout->isEditing() ) ) {
            return null;
        }

        return cbApprovalReturnRead($this->app->pdo, $this->app->permission, $this->post->id, $checkout->copyId()) ?: null;
    }
}
