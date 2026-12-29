<?php

namespace Cube\Post;

use Cube\App;
use Cube\Http\Response;

/* Beiträge als JSON-Datei ausliefern: einzeln oder alle Treffer einer Liste */

// Ein Beitrag ist aufgebaut wie die Antwort der API (GET /api/v2/post.php?id=...). Enthalten sind nur Felder, die der
// Benutzer in der Lesen- oder Bearbeiten-Ansicht sieht, auch in Absätzen.
final class PostExport
{
    private const FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

    public function __construct(
        private readonly App $app,
        private readonly PostArea $area
    )
    {
        foreach( ['cbExportFormats', 'cbExportFilterContent', 'cbPostRead'] as $function ) {
            include_once C_BACKEND_PATH ."function/function.$function.php";
        }
    }

    // Formate, die umgesetzt und im Container erlaubt sind: [Format => Name]
    public function formats(): array
    {
        return array_intersect_key(cbExportFormats(), array_flip($this->area->container['export']));
    }

    // null = der Inhalt lässt sich nicht als JSON darstellen
    public function post(
        Post $post
    ): ?Response
    {
        $json = $this->json([
            'export' => $this->head(),
            'post' => $post->row,
            'content' => $this->content($post->id)
        ], "Beitrag $post->id");

        return $json === null
            ? null
            : Response::download($this->area->type->value ."-$post->id.json", 'application/json; charset=utf-8', function() use ( $json ): void {
                echo $json;
            });
    }

    // Die Beiträge werden einzeln gelesen und gleich ausgegeben, damit auch große Listen nicht komplett im Speicher liegen
    public function list(
        string $source,  # overview|search
        array $ids       # In dieser Reihenfolge
    ): Response
    {
        $filename = $this->area->type->value .'-'. $this->area->id ."-$source-". date('Ymd-His') .'.json';

        return Response::download($filename, 'application/json; charset=utf-8', function() use ( $source, $ids ): void
        {
            @set_time_limit(300);

            $head = json_encode($this->head() + ['source' => $source, 'count' => count($ids)], self::FLAGS);
            echo "{\n    \"export\": ". self::indent($head, 1) .",\n    \"posts\": [";

            $first = true;

            foreach( $ids as $id )
            {
                // Liest nur, was der Benutzer sehen darf. Inzwischen gelöschte oder verschobene Beiträge entfallen.
                $row = cbPostRead($this->app->pdo, $this->app->permission, (int)$id);

                if( !$row || $row['deleted'] == 1 || (int)$row['containerId'] !== $this->area->id ) {
                    continue;
                }

                $json = $this->json(['post' => $row, 'content' => $this->content((int)$id)], "Beitrag $id");

                if( $json !== null ) {
                    echo ( $first ? '' : ',' ) ."\n        ". self::indent($json, 2);
                    $first = false;
                    flush();
                }
            }

            echo ( $first ? '' : "\n    " ) ."]\n}\n";
        });
    }

    private function head(): array
    {
        return [
            'format' => 'json',
            'created' => date('c'),
            'container' => ['id' => $this->area->id, 'name' => $this->area->name]
        ];
    }

    private function content(
        int $id
    ): mixed
    {
        return cbExportContent($this->app->lang, $this->app->pdo, $this->app->permission, $id, $this->area->id);
    }

    private function json(
        array $data,
        string $what
    ): ?string
    {
        $json = json_encode($data, self::FLAGS);

        if( $json === false ) {
            error_log("JSON error PostExport $what: ". json_last_error_msg());
            return null;
        }

        return $json;
    }

    // Mehrzeiliges JSON ab der zweiten Zeile einrücken
    private static function indent(
        string $json,
        int $level
    ): string
    {
        return str_replace("\n", "\n". str_repeat('    ', $level), $json);
    }
}
