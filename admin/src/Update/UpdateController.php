<?php

namespace Cube\Update;

use Cube\App;
use Cube\Http\Csrf;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\Login\LoginRepository;
use Cube\Login\LoginSession;
use Cube\Login\SignedOutPage;
use PDOException;

/* Datenbank-Update: ausstehende Migrationen aus admin/migrations/ einspielen */

// Nach dem Hochladen einer neuen Version leitet ini.php alle Seiten des Backends hierher um, solange Migrationen ausstehen
// (Frontend: Wartungsseite). Die Seite kommt ohne Rechte aus: Der neue Code könnte beim Lesen Spalten erwarten, die es noch
// nicht gibt. Ausführen darf das Update nur ein Superadmin.
final class UpdateController extends SignedOutPage
{
    private const RESULT = 'updateResult';  # Meldung des letzten Laufs in der Session

    private readonly LoginRepository $logins;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);
        $this->logins = new LoginRepository($app->pdo, C_TABLEPREFIX);
    }

    public function handle(
        Request $request
    ): Response
    {
        $this->loadLanguage($request);

        $ugcId = ( new LoginSession($this->logins) )->ugcId();
        $isSuperadmin = $ugcId !== null && $this->isSuperadmin($ugcId);

        if( $request->post('action') === 'run' )
        {
            $_SESSION[self::RESULT] = $isSuperadmin && ( new Csrf('update', $ugcId) )->valid($request, 'run')
                ? $this->run($ugcId)
                : ['error' => true, 'message' => $this->lang['update']['error']['permission']];

            // Neu laden, damit ein Aktualisieren der Seite das Update nicht noch einmal startet
            return Response::redirect(C_BACKEND_URL .'update/');
        }

        $result = $_SESSION[self::RESULT] ?? null;
        unset($_SESSION[self::RESULT]);

        include_once C_BACKEND_PATH .'function/function.cbMigrationPending.php';
        $schema = cbMigrationPending($this->app->pdo);

        return $this->page('update.php', [
            'result' => $result,
            'schema' => $schema,
            'migrations' => $this->titles($schema['pending']),
            'isSignedIn' => $ugcId !== null,
            'runHash' => $isSuperadmin ? ( new Csrf('update', $ugcId) )->token('run') : null,
            'logoutHash' => $ugcId === null ? null : ( new Csrf('index', $ugcId) )->token('logout')
        ]);
    }

    // Rückgabe: Meldung für die Seite
    private function run(
        int $ugcId
    ): array
    {
        include_once C_BACKEND_PATH .'function/function.cbMigrationRun.php';

        $result = cbMigrationRun($this->app->pdo, $ugcId);
        $text = $this->lang['update'];

        return [
            'error' => $result['error'] !== null,
            'message' => match( $result['error'] ) {
                null     => sprintf($text['success'], count($result['applied'])),
                'locked' => $text['error']['locked'],
                default  => sprintf($text['error']['failed'], self::number($result['failed']))
            }
        ];
    }

    private function isSuperadmin(
        int $ugcId
    ): bool
    {
        try {
            return $this->logins->isSuperadmin($ugcId);
        } catch( PDOException $e ) {
            error_log('PDO error UpdateController isSuperadmin: '. $e->getMessage());
            return false;
        }
    }

    // [Nummer => Titel] der ausstehenden Migrationen. Der Titel steht in der ersten Zeile: "-- Migration 003 (Datum): Titel"
    private function titles(
        array $files
    ): array
    {
        $titles = [];

        foreach( $files as $version => $file )
        {
            $handle = @fopen($file, 'r');
            $line = $handle ? trim((string)fgets($handle)) : '';
            $handle && fclose($handle);

            // Ohne Kommentar am Anfang gibt es keinen Titel
            $title = str_starts_with($line, '--') ? preg_replace('/^--\s*(Migration\s+\d+\s*(\([^)]*\))?\s*:\s*)?/i', '', $line) : '';
            $titles[self::number($version)] = $title !== '' ? $title : basename($file);
        }

        return $titles;
    }

    private static function number(
        ?int $version
    ): string
    {
        return str_pad((string)$version, 3, '0', STR_PAD_LEFT);
    }
}
