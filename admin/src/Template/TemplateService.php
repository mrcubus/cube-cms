<?php

namespace Cube\Template;

use Cube\Access\Access;
use Cube\Cache\CacheCleaner;
use Cube\TemplateFolder\TemplateFolder;
use PDO;
use PDOException;
use RuntimeException;

/* Templates und Abfragen für die Maske laden und speichern, dazu Versionen und Cache */

// Datenbank und Datei gehören zusammen: Die Datei wird als letzter Schritt der Transaktion geschrieben. Klappt das nicht,
// bleibt auch die Datenbank, wie sie war.
final class TemplateService
{
    // Ist beim Laden für die Maske eine Abfrage fehlgeschlagen?
    private bool $failed = false;

    public function __construct(
        private readonly TemplateRepository $templates,
        private readonly TemplateFiles $files,
        private readonly TemplatePolicy $policy,
        private readonly Access $access,
        private readonly array $lang,
        private readonly PDO $pdo,
        private readonly int $clientId
    ) {}

    // Maske mit den gespeicherten Angaben, $template null = neuer Eintrag im Ordner
    public function form(
        ?Template $template,
        bool $isQuery,
        TemplateFolder $folder,
        array $folders  # Ordner, in die sich der Eintrag verschieben lässt: [ID => ['title' => ..., 'depth' => ...]]
    ): TemplateForm
    {
        return $template
            ? TemplateForm::fromTemplate($template, $this->code($template), $folder, $this->containers(), $folders)
            : TemplateForm::blank($isQuery, $folder, $this->containers());
    }

    // Angaben prüfen und speichern, $template null = neuer Eintrag im Ordner.
    // Rückgabe: ID des gespeicherten Eintrags, bei Fehlern die Maske mit den Eingaben und Meldungen
    public function save(
        ?Template $template,
        bool $isQuery,
        TemplateFolder $folder,
        array $folders,
        array $post
    ): int|TemplateForm
    {
        $this->failed = false;

        $form = TemplateForm::fromPost($post, $isQuery, $template, $folder, $this->containers(), $folders, $this->lang,
            fn(string $filename) => $this->read('filename', fn() => $this->taken($filename, $template?->id, true), null)
        );

        // Nicht speichern: Ohne die Liste der Container ginge verloren, wo das Template verfügbar ist
        if( $this->failed ) {
            $form = $form->withError($this->lang['user']['error'][25]);
        }

        if( $form->errors ) {
            return $form;
        }

        try {
            $id = $this->templates->transaction(fn() => $template ? $this->update($template, $folder, $form) : $this->create($folder, $form));
        } catch( RuntimeException $e ) {
            $this->log('save', $e);
            return $form->withError($this->lang['user']['error'][25]);
        }

        if( $template && !$isQuery ) {
            $this->dropCache($id, $folder, $form->dropCache);
        }

        return $id;
    }

    private function create(
        TemplateFolder $folder,
        TemplateForm $form
    ): int
    {
        $random = bin2hex(random_bytes(10));

        $id = $this->templates->insert($form->columns() + [
            'type' => $form->isQuery ? 'query' : 'code',
            'random' => $form->isQuery ? null : $random,
            'containerId' => $folder->id
        ], $this->access->ugcId());

        if( !$form->isQuery ) {
            $this->files->write($id, $random, $form->code);
        }

        return $id;
    }

    private function update(
        Template $template,
        TemplateFolder $folder,
        TemplateForm $form
    ): int
    {
        $code = $this->code($template);
        $columns = $form->columns();

        // Den bisherigen Stand sichern, wenn der Ordner es verlangt oder erlaubt und sich etwas geändert hat
        $keep = ( $folder->versionControl === 'forced' || ( $folder->versionControl === 'optional' && $form->newVersion ) )
            && ( $template->differsFrom($columns) || $form->code !== $code );

        if( $keep ) {
            $this->templates->saveVersion($template->id, $code, $folder->maxVersions);
        }

        $this->templates->update($template->id, $columns + ['containerId' => $form->folderId], $keep, $this->access->ugcId());

        if( !$template->isQuery ) {
            $this->files->write($template->id, $template->random, $form->code);
        }

        return $template->id;
    }

    // Einen früheren Stand zurückholen, der jetzige wird selbst zur Version. Rückgabe: null = erledigt, sonst die Meldung
    public function restoreVersion(
        Template $template,
        Template $version,
        TemplateFolder $folder
    ): ?string
    {
        try {
            $message = $this->taken($version->filename, $template->id);

            if( $message !== null ) {
                return $message;
            }

            $code = $this->code($template);

            // Beide Stände sind gleich
            if( !$template->differsFrom($version->columns()) && $code === $version->code ) {
                return null;
            }

            $this->templates->transaction(function() use ( $template, $version, $folder, $code ): void
            {
                $this->templates->saveVersion($template->id, $code, $folder->maxVersions);
                $this->templates->update($template->id, $version->columns(), true, $this->access->ugcId());

                if( !$template->isQuery ) {
                    $this->templates->limitDefault($template->id, $version->default);
                    $this->files->write($template->id, $template->random, $version->code);
                }
            });
        } catch( RuntimeException $e ) {
            $this->log('restoreVersion', $e);
            return $this->lang['user']['error'][25];
        }

        if( !$template->isQuery ) {
            $this->dropCache($template->id, $folder, $folder->cachedropDefault === 'drop');
        }

        return null;
    }

    // Meldung, wenn es den Dateinamen schon gibt, sonst null. Mit $link führt sie zu dem Eintrag, wenn man ihn öffnen darf.
    public function taken(
        string $filename,
        ?int $exceptId = null,
        bool $link = false
    ): string|array|null
    {
        $other = $this->templates->withFilename($filename, $exceptId);

        if( !$other ) {
            return null;
        }

        $text = $this->lang['template']['error'];

        if( $link && $this->policy->canOpen($other->folderId, true) ) {
            return ['html' => sprintf($text[$other->isQuery ? 11 : 12], cbHtml(C_BACKEND_URL .'template/?'. cbBuildQuery(['id' => $other->id])))];
        }

        return $text[$other->isQuery ? 10 : 5];
    }

    // Beitragsarten und Medienordner untereinander wie im Baum: [ID => ['title' => ..., 'depth' => ..., 'type' => ...]]
    public function containers(): array
    {
        include_once C_BACKEND_PATH .'function/function.cbBuildNestedParentArray.php';

        $tree = cbBuildNestedParentArray($this->read('containers', fn() => $this->templates->containers(), []), $this->lang);
        cbSortNestedParentArray($tree, 'title', 'asc');

        return cbBuildFlatParentArray($tree);
    }

    // Code eines Templates oder eines früheren Stands. Abfragen haben keinen, eine fehlende Datei gilt als leer.
    public function code(
        Template $template
    ): string
    {
        return $template->code ?? ( $template->isQuery ? '' : $this->files->read($template->id, $template->random) ?? '' );
    }

    // Seiten im Cache verwerfen, die mit dem Template entstanden sind. $wanted gilt nur, wenn der Ordner die Wahl lässt.
    private function dropCache(
        int $id,
        TemplateFolder $folder,
        bool $wanted
    ): void
    {
        if( $folder->caching === 'disabled' || $folder->cachedrop === 'forced' || ( $folder->cachedrop === 'optional' && $wanted ) )
        {
            ( new CacheCleaner($this->pdo, C_TABLEPREFIX, C_CACHE_PATH, $this->clientId) )->template($id);
        }
    }

    // Abfrage ausführen. Ein Fehler wird protokolliert und gemerkt, dann gilt $default.
    private function read(
        string $what,
        callable $query,
        mixed $default
    ): mixed
    {
        try {
            return $query();
        } catch( PDOException $e ) {
            $this->failed = true;
            $this->log($what, $e);
            return $default;
        }
    }

    // PDOException ist auch eine RuntimeException
    private function log(
        string $what,
        RuntimeException $e
    ): void
    {
        error_log("TemplateService {$what}: ". $e->getMessage());
    }
}
