<?php

namespace Cube\Website;

use PDO;
use PDOException;

/* Stand der laufenden Ausgabe: Worauf beziehen sich cbData(), cbList() und die anderen Funktionen gerade? */

// Es gibt nur einen je Seitenaufruf, die Funktionen holen ihn mit cbState(). Templates sehen die Werte unter ihren gewohnten
// Namen, das sind Referenzen hierher: Was ein Template dort ändert, ändert sich auch hier.
final class RenderState
{
    public int|string|null $postId = null;     # $postId_TEMP: aktueller Beitrag, in Listen der jeweilige Eintrag
    public mixed $tempvar = null;              # $tempvar: Werte, die Templates untereinander weitergeben
    public ?array $list = null;                # $listval: Angaben zur laufenden Liste
    public int|string|null $cachetime = null;  # $cachetime: Cachezeit des laufenden Templates in Minuten
    public bool $incomplete = false;           # $cbRenderError: Ein Teil fehlt wegen eines Datenbankfehlers, nichts mehr cachen
    public ?array $preload = null;             # IDs der laufenden Liste, siehe Preload

    public function __construct(
        public readonly PDO $pdo,
        public readonly int $clientId,
        public readonly int $previewId  # Beitrag, dessen Vorschau angesehen wird, sonst 0
    ) {}

    // $work mit anderen Werten ausführen, danach gelten wieder die bisherigen, auch nach einer Exception
    public function with(
        array $values,  # [Eigenschaft => Wert]
        callable $work
    ): mixed
    {
        $outer = [];
        foreach( $values as $name => $value ) {
            $outer[$name] = $this->$name;
            $this->$name = $value;
        }

        try {
            return $work();
        } finally {
            foreach( $outer as $name => $value ) {
                $this->$name = $value;
            }
        }
    }

    // Etwas aus der Datenbank holen. Bei einem Fehler fehlt nur dieser Teil der Seite, sie darf dann aber nicht in den Cache.
    public function attempt(
        string $name,          # Für das Protokoll
        callable $work,
        mixed $default = null  # Rückgabe bei einem Fehler
    ): mixed
    {
        try {
            return $work();
        } catch( PDOException $e ) {
            error_log("PDO error {$name}: ". $e->getMessage());
            $this->incomplete = true;

            return $default;
        }
    }

    // Wert einer Funktion übergeben: Mit "tempvar" kommt er in $tempvar und wird zurückgegeben, ein Array wird immer zurückgegeben,
    // alles andere ausgegeben (Rückgabe null)
    public function deliver(
        array $options,
        mixed $value
    ): mixed
    {
        if( isset($options['tempvar']) ) {
            $this->tempvar[$options['tempvar']] = $value;
            return $value;
        }

        if( is_array($value) ) {
            return $value;
        }

        echo $value;

        return null;
    }
}
