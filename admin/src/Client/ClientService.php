<?php

namespace Cube\Client;

use Cube\Access\Access;
use PDOException;

/* Mandanten für die Maske laden, speichern und endgültig löschen */

final class ClientService
{
    public function __construct(
        private readonly ClientRepository $clients,
        private readonly ClientFiles $files,
        private readonly Access $access,
        private readonly array $lang
    ) {}

    // Maske mit den gespeicherten Angaben, null = neuer Mandant
    public function form(
        ?Client $client
    ): ClientForm
    {
        return $client ? ClientForm::fromClient($client) : ClientForm::blank();
    }

    // Angaben prüfen und speichern, $client null = neuer Mandant.
    // Rückgabe: ID des gespeicherten Mandanten, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?Client $client,
        array $post
    ): int|ClientForm
    {
        $failed = false;

        $form = ClientForm::fromPost($post, $this->lang, function(string $domain) use ( $client, &$failed ): bool
        {
            try {
                return $this->clients->domainTaken($domain, $client?->id);
            } catch( PDOException $e ) {
                $this->log('domain', $e);
                $failed = true;
                return false;
            }
        });

        // Ohne vollständige Prüfung nicht speichern
        if( $failed ) {
            return $form->withErrors([$this->lang['client']['error'][10]]);
        }

        if( $form->errors ) {
            return $form;
        }

        try
        {
            if( !$client ) {
                return $this->clients->insert($form->columns(), $this->access->ugcId());
            }

            // Die Version steigt nur, wenn sich etwas geändert hat
            $changed = $form->columns() !== ClientForm::fromClient($client)->columns();
            $this->clients->update($client->id, $form->columns(), $changed, $this->access->ugcId());

            return $client->id;
        } catch( PDOException $e ) {
            $this->log('save', $e);
            return $form->withErrors([$this->lang['client']['error'][10]]);
        }
    }

    // Endgültig aus dem Papierkorb löschen, ohne $id alle. Die Dateien erst, wenn die Datenbank fertig ist.
    public function deleteFinal(
        ?int $id = null
    ): void
    {
        foreach( $this->clients->deleteFinal($id) as $clientId ) {
            $this->files->delete($clientId);
        }
    }

    private function log(
        string $what,
        PDOException $e
    ): void
    {
        error_log("PDO error ClientService {$what}: ". $e->getMessage());
    }
}
