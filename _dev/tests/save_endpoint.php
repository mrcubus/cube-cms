<?php

/* Gegenstelle für save.php und uploads.php: ruft cbPostSave() mit echten Datei-Uploads auf (nur im Webserver des Tests) */

// Löst auf Wunsch beim n-ten Schreibbefehl ("failAt") oder beim Festschreiben ("failCommit") einen Fehler aus.

if( PHP_SAPI !== 'cli-server' || !getenv('T_WORK') ) {
    http_response_code(403);
    exit;
}

define('C_TABLEPREFIX', 'cube_');
define('C_BACKEND_PATH', str_replace('\\', '/', dirname(__DIR__, 2)) .'/admin/');
define('C_MEDIA_PATH', getenv('T_WORK') .'media/');
define('C_MEDIA_SALT', 'x');
define('C_CACHE_PATH', getenv('T_WORK') .'cache/');
ini_set('display_errors', '0');

$writes = 0;
$failed = null;

class TestStatement extends PDOStatement
{
    protected function __construct() {}

    public function execute(?array $params = null): bool
    {
        // Der Cache wird erst nach dem Speichern geleert und zählt nicht dazu
        if( preg_match('/^\s*(INSERT|UPDATE|DELETE)/i', $this->queryString) && !str_contains($this->queryString, 'cube_cache') ) {
            $GLOBALS['writes']++;
            if( $GLOBALS['writes'] === (int)($_POST['failAt'] ?? 0) ) {
                $GLOBALS['failed'] = substr($this->queryString, 0, 80);
                throw new PDOException('TESTFEHLER '. $GLOBALS['writes']);
            }
        }
        return parent::execute($params);
    }
}

class TestPDO extends PDO
{
    public function commit(): bool
    {
        if( !empty($_POST['failCommit']) ) {
            $GLOBALS['failed'] = 'COMMIT';
            throw new PDOException('TESTFEHLER COMMIT');
        }
        return parent::commit();
    }
}

$pdo = new TestPDO('mysql:host='. getenv('T_DBHOST') .';dbname='. getenv('T_DB') .';charset=utf8mb4', getenv('T_DBUSER'), (string)getenv('T_DBPASSWORD'), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_STATEMENT_CLASS => ['TestStatement'],
]);
if( !empty($_POST['strict']) ) {
    $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
}

require C_BACKEND_PATH .'src/autoload.php';
foreach( ['cbPostSave', 'cbContentContainerFields', 'cbContentContainerStructure', 'cbContentContainerRead', 'cbCleanString', 'cbBuildNestedParentArray', 'cbRuleApplies'] as $function ) {
    include_once C_BACKEND_PATH ."function/function.$function.php";
}
include C_BACKEND_PATH .'lang/de-DE/language.php';

$permission = ['clientId' => 1, 'ugcId' => 1, 'type' => 'admin'];
$types = $pdo->query('SELECT `id`, `type`, `fieldname`, `mode` FROM `cube_fields`')->fetchAll(PDO::FETCH_UNIQUE);

// Feldwerte in die Form bringen, die cbValidatePost() liefert
$complete = function(array $posts) use ( &$complete, $types )
{
    foreach( $posts as &$fields ) {
        foreach( $fields as $fieldId => &$field ) {
            $type = $types[$fieldId];
            if( $type['type'] == 'upload' ) {
                $field += ['focus' => null];
                if( isset($field['file']) ) {
                    $field['content'] = $_FILES[$field['file']];
                    if( isset($field['preview']) ) {
                        $field['content']['pdfPreview'] = $_FILES[$field['preview']];
                    }
                }
            }
            $field += ['type' => $type['type'], 'fieldname' => $type['fieldname'], 'content' => null];
            if( $type['mode'] == 'embed' && $field['content'] ) {
                $field['content'] = $complete($field['content']);
            }
        }
    }
    return $posts;
};

$id = $_POST['id'] ?: null;
$allFields = cbContentContainerFields($pdo, $permission, 1);
$structure = cbContentContainerStructure($lang, $pdo, $permission, 1, $allFields);
$container = cbContentContainerRead($pdo, $permission, 1);
$exception = null;

try {
    $result = cbPostSave($pdo, $permission, $lang, ['action' => $id ? 'edit' : 'new', 'id' => $id], $complete(json_decode($_POST['content'], true)), [], $structure['edit'], $allFields, $container, $_POST['zone'] ?? 'content');
} catch (Throwable $e) {
    $result = 'EXCEPTION';
    $exception = get_class($e) .': '. $e->getMessage() .' '. basename($e->getFile()) .':'. $e->getLine();
}

echo json_encode(['result' => $result, 'exception' => $exception, 'failed' => $failed, 'open' => $pdo->inTransaction()]);
