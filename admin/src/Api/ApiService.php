<?php

namespace Cube\Api;

use Cube\Access\Access;
use PDOException;
use RuntimeException;

/* API-Zugänge für die Maske laden und speichern */

final class ApiService
{
    public function __construct(
        private readonly ApiRepository $apis,
        private readonly Access $access,
        private readonly array $lang,
        private readonly string $sslConfig  # C_SSL_PATH
    ) {}

    // Maske mit den gespeicherten Angaben, null = neuer Zugang
    public function form(
        ?Api $api
    ): ApiForm
    {
        $tree = $this->apis->groupTree($this->lang);

        return $api ? ApiForm::fromApi($api, $tree, $this->apis->groupIds($api->id)) : ApiForm::blank($tree);
    }

    // Angaben prüfen und speichern, $api null = neuer Zugang samt Schlüsselpaar.
    // Rückgabe: ID des gespeicherten Zugangs, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?Api $api,
        array $post
    ): int|ApiForm
    {
        $failed = false;

        // Nach einem Fehler geht es weiter, damit die Eingaben in der Maske stehen bleiben
        $check = function(string $what, callable $query, mixed $default) use ( &$failed ): mixed
        {
            try {
                return $query();
            } catch( PDOException $e ) {
                error_log("PDO error ApiService {$what}: ". $e->getMessage());
                $failed = true;
                return $default;
            }
        };

        $form = ApiForm::fromPost(
            $post,
            $check('groups', fn() => $this->apis->groupTree($this->lang), []),
            $this->lang,
            fn(string $column, string $value) => $check($column, fn() => $this->apis->taken($column, $value, $api?->id), false)
        );

        // Ohne vollständige Prüfung nicht speichern
        if( $failed ) {
            return $form->withErrors([$this->lang['api']['error'][13]]);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            $keys = $api ? null : KeyPair::generate($this->sslConfig);
        } catch( RuntimeException $e ) {
            // Einzelheiten nur ins Protokoll
            error_log('OpenSSL error ApiService: '. $e->getMessage());
            return $form->withErrors([$this->lang['api']['error'][14]]);
        }

        $id = $check('save', fn() => $api ? $this->update($api, $form) : $this->create($form, $keys), null);

        return $id ?? $form->withErrors([$this->lang['api']['error'][13]]);
    }

    private function update(
        Api $api,
        ApiForm $form
    ): int
    {
        $this->apis->update($api->id, $form->columns(), $form->groupIds, $this->access->ugcId());

        return $api->id;
    }

    private function create(
        ApiForm $form,
        KeyPair $keys
    ): int
    {
        $id = $this->apis->insert($form->columns() + ['kid' => $keys->kid, 'publicKey' => $keys->publicKey], $form->groupIds, $this->access->ugcId());

        // Die nächste Seite zeigt den Private Key einmalig an
        PendingKey::remember($id, $keys->privateKey);

        return $id;
    }
}
