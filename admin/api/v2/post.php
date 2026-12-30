<?php

declare(strict_types=1);

/**
 * post.php
 * --------
 * API-Endpoint für Posts.
 *
 * GET    /api/v2/post.php?cid=5        → Liste der Posts in Container 5, siehe Cube\Api\PostQuery für Filter und Blättern
 * GET    /api/v2/post.php?id=123       → Einzelner Post
 * POST   /api/v2/post.php              → Neuen Post erstellen
 * PUT    /api/v2/post.php?id=123       → Post aktualisieren
 * POST   /api/v2/post.php?id=123       → dasselbe, für Dateien nötig: PHP nimmt sie nur bei POST an
 * DELETE /api/v2/post.php?id=123       → Post löschen (in den Papierkorb, wenn der Container einen hat)
 * DELETE /api/v2/post.php?id=123&final=1 → Post endgültig löschen (bei aktivem Papierkorb nur aus dem Papierkorb)
 *
 * Mit Dateien: multipart/form-data mit dem JSON im Feld "json" und den Dateien in files[Feld-ID], siehe Cube\Api\UploadedFiles.
 */

use Cube\Api\PostQuery;
use Cube\Api\RequestError;
use Cube\Api\UploadedFiles;

require_once __DIR__ . '/api_bootstrap.php';
require_once __DIR__ . '/auth.php';

// CMS-Funktionen laden die cbPostSave() intern braucht
include_once C_BACKEND_PATH . 'function/function.cbPermission.php';
include_once C_BACKEND_PATH . 'function/function.cbPostSave.php';
include_once C_BACKEND_PATH . 'function/function.cbPostRead.php';
include_once C_BACKEND_PATH . 'function/function.cbPostDelete.php';
include_once C_BACKEND_PATH . 'function/function.cbContentContainerRead.php';
include_once C_BACKEND_PATH . 'function/function.cbContentContainerFields.php';
include_once C_BACKEND_PATH . 'function/function.cbContentContainerStructure.php';
include_once C_BACKEND_PATH . 'function/function.cbContentContainerContent.php';
include_once C_BACKEND_PATH . 'function/function.cbPostChanges.php';
include_once C_BACKEND_PATH . 'function/function.cbPostState.php';
include_once C_BACKEND_PATH . 'function/function.cbPostVersion.php';

// Funktion zum Erstellen von Arrays für Parent-Container
include_once C_BACKEND_PATH .'function/function.cbBuildNestedParentArray.php';

include_once C_BACKEND_PATH . 'function/function.cbCleanString.php';
include_once C_BACKEND_PATH . 'function/function.cbValidatePost.php';
include_once C_BACKEND_PATH . 'function/function.cbValidateDate.php';
include_once C_BACKEND_PATH . 'function/function.cbValidateField.php';
include_once C_BACKEND_PATH . 'function/function.cbHtml.php';
include_once C_BACKEND_PATH . 'function/function.cbBuildQuery.php';
include_once C_BACKEND_PATH . 'function/function.cbCreateThumbnail.php';

// ------------------------------------------------------------------
// 1. Authentifizieren
// ------------------------------------------------------------------
$user = authenticate($pdo);
// __pre($user, 'data', '#01 - Benutzer und Berechtigungen');

// ------------------------------------------------------------------
// 2. Permission wird bereits beim User zusammengestellt und mit übergeben.
// ------------------------------------------------------------------
$permission = $user['permission'];
// __pre($permission, 'data', '#02 - Rechte für eingeloggten Benutzer auslesen');

// ------------------------------------------------------------------
// 3. JSON und Dateien lesen
// ------------------------------------------------------------------
$isMultipart = str_starts_with(strtolower(trim($_SERVER['CONTENT_TYPE'] ?? '')), 'multipart/form-data');

if( $isMultipart && $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
    respondError(415, 'Files can only be sent with POST. Use POST with the parameter "id" to update a post.');
}

// Einen zu großen Aufruf verwirft PHP ganz
if( $isMultipart && !$_POST && !$_FILES && (int)( $_SERVER['CONTENT_LENGTH'] ?? 0 ) > Cube\Http\UploadLimit::total() && Cube\Http\UploadLimit::total() > 0 ) {
    respondError(413, 'Request is larger than the server allows ('. Cube\Http\UploadLimit::total() .' bytes)');
}

$rawBody = $isMultipart ? ( is_string($_POST['json'] ?? null) ? $_POST['json'] : '' ) : file_get_contents('php://input');
$data    = (!empty($rawBody)) ? (json_decode($rawBody, true) ?? []) : [];
// __pre($data, 'peru', '#03 - Zu verarbeitende Daten inkl. Container-ID');

if( !empty($rawBody) && json_last_error() !== JSON_ERROR_NONE ) {
    respondError(400, 'Invalid JSON', code: 'invalid_json');
}
if( !is_array($data) ) {
    respondError(400, 'JSON must be an object', code: 'invalid_json');
}

// ------------------------------------------------------------------
// 4. Routing
// ------------------------------------------------------------------
try {
    $files = new UploadedFiles($_FILES);

    match( $_SERVER['REQUEST_METHOD'] )
    {
        'GET'    => handleRead($pdo, $user, $data),
        'POST'   => isset($_GET['id']) ? handleUpdate($pdo, $user, $data, $files) : handleCreate($pdo, $user, $data, $files),
        'PUT'    => handleUpdate($pdo, $user, $data, $files),
        'DELETE' => handleDelete($pdo, $user, $data),
        default  => respondError(405, 'Method not allowed'),
    };
} catch( RequestError $e ) {
    respondError(400, $e->getMessage());
}

// -----------------------------------------------------------------------
// Handler-Funktionen
// -----------------------------------------------------------------------

/**
 * GET /api/v2/post.php?cid=5     → Posts im Container, seitenweise: Angaben und Filter siehe Cube\Api\PostQuery
 * GET /api/v2/post.php?id=123    → einzelner Post
 */
function handleRead(
    PDO $pdo,
    array $user,
    array $data
): void
{
    $id  = $_GET['id']  ?? null;
    $cid = $_GET['cid'] ?? null;

    try {
        // Einzelnen Post lesen
        if ($id !== null) {
            if (!is_numeric($id)) {
                respondError(400, 'Parameter "id" is missing or invalid');
            }

            $post = cbPostRead($pdo, $user['permission'], (int) $id);
            if (!$post) {
                respondError(404, 'Post not found');
            }

            // Leserecht auf den Container des Posts prüfen
            $container = apiContainer($pdo, $user['permission'], (int) $post['containerId']);
            if( !$container ) {
                respondError(404, 'Post not found');
            }
            if( !apiHasContainerPermission($user['permission'], $container, 'view') ) {
                respondError(403, 'Not allowed to read posts in this container');
            }

            // Stand für ein späteres Update (siehe handleUpdate), vor dem Inhalt lesen
            $state = cbPostState($pdo, (int) $user['permission']['clientId'], (int) $id);

            // Felder mit Inhalt anreichern
            $content = cbContentContainerContent(
                $user['lang'],
                $pdo,
                $user['permission'],
                (int) $id,
                'view'
            );

            respondSuccess(['post' => $post, 'content' => $content, 'state' => $state]);
        }

        // Liste aller Posts in einem Container
        if ($cid === null || !is_numeric($cid)) {
            respondError(400, 'Parameter "cid" is missing or invalid');
        }

        // Leserecht auf den Container prüfen
        $container = apiContainer($pdo, $user['permission'], (int) $cid);
        if( !$container ) {
            respondError(404, 'Container not found');
        }
        if( !apiHasContainerPermission($user['permission'], $container, 'view') ) {
            respondError(403, 'Not allowed to read posts in this container');
        }

        $fields = cbContentContainerFields($pdo, $user['permission'], (int) $cid);
        if( isset($fields['failed']) ) {
            respondError(500, 'Database error while reading');
        }

        respondSuccess(( new PostQuery($pdo, C_TABLEPREFIX, $user['permission'], $container, $fields['view'], $_GET) )->read());
    } catch (PDOException $e) {
        respondError(500, 'Database error while reading', $e->getMessage());
    }
}

/**
 * POST /api/v2/post.php
 * Body: { "cid": 5, "fields": { "title": "Mein Titel", "text": "..." } }
 */
function handleCreate(
    PDO $pdo,
    array $user,
    array $data,
    UploadedFiles $uploads
): void
{
    // Die Container-ID ist Pflichtfeld, damit wir wissen in welchem Container der Post erstellt
    // werden soll.
    if( !isset($data['cid']) || !is_numeric($data['cid']) ) {
        respondError(400, 'Field "cid" is missing or invalid');
    }

    // Ein Medium kann auch nur aus einer Datei bestehen
    if( $uploads->fieldIds() ) {
        $data += ['data' => ['new-1' => []]];
    }

    // "data" ist Pflichtfeld und muss ein Array (JSON-Objekt) sein
    if( !isset($data['data']) || !is_array($data['data']) ) {
        respondError(400, 'Field "data" is missing or invalid');
    }

    // Content-Array aus den übergebenen Daten. Es spielt zunächst keine Rolle, ob die Daten valide
    // sind. Wir validieren sie später. Wenn sie  zu einem Feld passen, werden sie übernommen. Wenn
    // nicht, werden sie ignoriert.
    $rawContent = $data['data'];

    if( !is_array(reset($rawContent)) ) {
        respondError(400, 'Field "data" must have the form {"new-1": {"<field ID>": value}}');
    }
    // __pre($rawContent, 'data', '#01 - Content-Array aus den übergebenen Daten');

    // Container-ID aus den übergebenen Daten
    $containerId = (int) $data['cid'];

    // Eigenschaften des Containers laden
    $container = apiContainer($pdo, $user['permission'], $containerId);
    // __pre($container, 'data', '#02 - Eigenschaften des Containers');

    // Wenn der Container nicht existiert, kann auch kein Post erstellt werden
    if( !$container ) {
        respondError(404, 'Container not found');
    }

    // Recht zum Anlegen in diesem Container prüfen
    if( !apiHasContainerPermission($user['permission'], $container, 'new') ) {
        respondError(403, 'Not allowed to create posts in this container');
    }

    // Zone bestimmen
    $zone = ($container['type'] === 'content') ? 'content' : 'media';
    // __pre($zone, 'data', '#03 - Zone');

    // Alle Felder des Containers laden
    $allFields = cbContentContainerFields($pdo, $user['permission'], $containerId);
    // __pre($allFields, 'data', '#04 - Alle Felder des Containers');

    // Struktur des Containers laden (für Validierung)
    $structure = cbContentContainerStructure($user['lang'], $pdo, $user['permission'], $containerId, $allFields);
    // __pre($structure, 'data', '#05 - Struktur des Containers');

    // Parameter für cbValidatePost() vorbereiten
    $param = [
        'action' => 'new',
        'container' => $containerId
    ];

    // Array mit allen URL-Eingaben. Anhand der Werte kann geprüft werden, dass
    // nicht innerhalb eines Posts (z.B. mit Embed) mehrmals die gleiche URL
    // vergeben wird.
    $urlArray = [];
    $uniqueArray = [];

    // Gesamten Post validieren
    $result = cbValidatePost(
        $user['lang'],        # Sprachdatei
        $pdo,                 # DB-Verbindung
        $user['permission'],  # Zugriffsrechte
        $param,               # URL-Parameter
        $rawContent,          # POST-Array
        $uploads->forPost(key($rawContent)),  # FILES-Array
        $structure['edit'],   # Struktur des Containers
        $structure['all'],    # Gesamte Struktur (inkl. ausgeblendeter Felder)
        $allFields,           # Alle Felder des Containers
        $container,           # Einstellungen des Containers
        $urlArray,            # Array mit Werten für URLs
        $uniqueArray          # Array mit eindeutigen Werten für ein Feld
    );
    // __pre($result['data'], 'data', '#06 - Validierte Daten');

    // Fehler-Array
    $errors = $result['error'];

    // Wenn Validierungsfehler aufgetreten sind, wird eine Fehlerantwort ausgegeben
    if( !empty($errors) ) {
        respondError(400, 'Validation failed', null, apiFieldErrors($errors, $result['data']), 'validation_failed');
    }
    $uploads->assertUsed($result['data'][key($rawContent)] ?? []);

    // Daten-Array
    $content = $result['data'];

    // Files-Array
    $files = $result['files'];

    // Wenn keine Fehler aufgetreten sind, wird der Post gespeichert
    $postId = cbPostSave(
        $pdo,
        $user['permission'],
        $user['lang'],
        $param,
        $content,
        $files,
        $structure['edit'],
        $allFields,
        $container,
        $zone
    );
    // __pre($postId, 'data', '#07 - Post-ID von cbPostSave()');

    if( !$postId ) {
        respondError(500, 'Post could not be created');
    }

    respondSuccess([
        'message' => 'Post successfully created',
        'id'      => (int) $postId,
    ], 201);
}

/**
 * PUT /api/v2/post.php?id=123
 * Body: { "data": { "<Feld-ID>": "Neuer Titel" }, "state": "…" }
 *
 * "state" ist freiwillig: der Wert aus GET /api/v2/post.php?id=123. Wurde der Post seitdem geändert, wird nichts
 * gespeichert und mit 409 geantwortet. Ohne "state" werden die geschickten Felder immer überschrieben.
 */
function handleUpdate(PDO $pdo, array $user, array $data, UploadedFiles $uploads): void
{
    $id = $_GET['id'] ?? null;

    if( $id === null || !is_numeric($id) ) {
        respondError(400, 'Parameter "id" is missing or invalid');
    }

    $id = (int) $id;
    // __pre($id, 'fuchsia', '#00 - Post-ID, die aktualisiert werden soll');

    // Es lässt sich auch nur eine Datei austauschen
    if( $uploads->fieldIds() ) {
        $data += ['data' => []];
    }

    // "data" ist Pflichtfeld und muss ein Array (JSON-Objekt) sein
    if( !isset($data['data']) || !is_array($data['data']) ) {
        respondError(400, 'Field "data" is missing or invalid');
    }

    if( isset($data['state']) && !is_string($data['state']) ) {
        respondError(400, 'Field "state" must be a string');
    }

    // Post laden – stellt zugleich sicher, dass der Post existiert und zum Client gehört
    $post = cbPostRead($pdo, $user['permission'], $id);
    if( !$post ) {
        respondError(404, 'Post not found');
    }
    // __pre($post, 'dark', '#01 - Bisherige Post-Daten aus der DB');

    $containerId = (int) $post['containerId'];
    $container   = apiContainer($pdo, $user['permission'], $containerId);

    if( !$container ) {
        respondError(404, 'Post not found');
    }
    // __pre($container, 'dark', '#01 - Bisherige Container-Daten aus der DB');

    // Recht zum Bearbeiten in diesem Container prüfen
    if( !apiHasContainerPermission($user['permission'], $container, 'edit') ) {
        respondError(403, 'Not allowed to edit posts in this container');
    }

    $zone      = ($container['type'] === 'content') ? 'content' : 'media';
    $allFields = cbContentContainerFields($pdo, $user['permission'], $containerId);
    $structure = cbContentContainerStructure($user['lang'], $pdo, $user['permission'], $containerId, $allFields);

    // Bestehenden Content laden (angereichertes Format mit 'content', 'hash', 'lat', ... je Feld)
    // Ohne ihn würden alle nicht mitgeschickten Felder geleert
    try {
        $existing = cbContentContainerContent($user['lang'], $pdo, $user['permission'], $id, 'edit');
    } catch (PDOException $e) {
        respondError(500, 'Post could not be read', $e->getMessage());
    }
    // __pre($existing, 'select', '#01 - Post-Daten aus der DB');

    // In das Format der Bearbeiten-Maske umwandeln (auch innerhalb von Absätzen), das
    // cbValidatePost() als Input erwartet (gleiche Form wie ein vom Client gesendeter Feldwert)
    $existingRaw = cbPostChangesFormValues($pdo, $user['permission'], $existing, $allFields['edit']);

    // Client-Werte über die bestehenden Werte legen. Felder, die der Client nicht mitschickt,
    // behalten ihren bestehenden Wert (kein Merge auf Feld-Unterebene, sondern pro Feld-ID).
    $rawContent = [
        $id => array_replace($existingRaw, $data['data'])
    ];
    // __pre($rawContent, 'data', '#01 - raw Content-Array aus den übergebenen Daten');

    $param = [
        'action'    => 'edit',
        'id'        => $id,
        'container' => $containerId,
    ];

    // Array mit allen URL-Eingaben. Anhand der Werte kann geprüft werden, dass
    // nicht innerhalb eines Posts (z.B. mit Embed) mehrmals die gleiche URL
    // vergeben wird.
    $urlArray = [];
    $uniqueArray = [];

    // Gesamten Post validieren
    $result = cbValidatePost(
        $user['lang'],        # Sprachdatei
        $pdo,                 # DB-Verbindung
        $user['permission'],  # Zugriffsrechte
        $param,                # URL-Parameter
        $rawContent,           # POST-Array (bestehend + überschriebene Felder)
        $uploads->forPost($id), # FILES-Array
        $structure['edit'],    # Struktur des Containers
        $structure['all'],     # Gesamte Struktur (inkl. ausgeblendeter Felder)
        $allFields,            # Alle Felder des Containers
        $container,            # Einstellungen des Containers
        $urlArray,             # Array mit Werten für URLs
        $uniqueArray           # Array mit eindeutigen Werten für ein Feld
    );
    // __pre($result, 'insert', '#02 - Validierte Daten');

    // Fehler-Array
    $errors = $result['error'];

    if( !empty($errors) ) {
        respondError(400, 'Validation failed', null, apiFieldErrors($errors, $result['data']), 'validation_failed');
    }
    $uploads->assertUsed($result['data'][$id] ?? []);

    // Daten-Array
    $content = $result['data'];

    // Files-Array
    $files = $result['files'];

    // Vom Client geschickte Felder, die es im Container gibt und die bearbeitet werden dürfen
    $sentFields = array_keys(array_intersect_key($data['data'] + array_flip($uploads->fieldIds()), $content[$id] ?? []));

    // Ohne solche Felder gibt es nichts zu speichern
    if( empty($sentFields) ) {
        respondSuccess([
            'message' => 'Post successfully updated',
            'id'      => $id,
        ]);
    }

    $updateStructure = apiUpdateStructure($pdo, $user['permission'], $structure['edit'], $allFields['edit'], $sentFields, $containerId);
    $save = fn() => cbPostVersionSave($pdo, $user['permission'], $container, $id, null, fn() => cbPostSave(
        $pdo,
        $user['permission'],
        $user['lang'],
        $param,
        $content,
        $files,
        $updateStructure,
        $allFields,
        $container,
        $zone
    ));

    try {
        $postId = isset($data['state'])
            ? cbPostSaveIfUnchanged($pdo, (int) $user['permission']['clientId'], $id, $data['state'], $save)
            : $save();
    } catch (cbPostConflictException $e) {
        respondError(409, 'Post has been changed since it was read. Nothing was saved. Read the post again and repeat the update.');
    }

    if( !$postId ) {
        respondError(500, 'Post could not be updated');
    }

    respondSuccess([
        'message' => 'Post successfully updated',
        'id'      => $id,
    ]);
}

/**
 * DELETE /api/v2/post.php?id=123          → in den Papierkorb (ohne Papierkorb: endgültig)
 * DELETE /api/v2/post.php?id=123&final=1  → endgültig löschen
 *
 * Gleiche Regeln wie im Backend (Post\PostViewController, Aktionen 'delete' und 'deleteFinal'):
 * - In den Papierkorb nur bei aktivem Papierkorb, nicht bereits gelöscht, ohne aktive Unter-Posts.
 * - Endgültig löschen bei aktivem Papierkorb nur aus dem Papierkorb heraus, und nur ohne Unter-Posts.
 */
function handleDelete(PDO $pdo, array $user, array $data): void
{
    $id = $_GET['id'] ?? null;

    if ($id === null || !is_numeric($id)) {
        respondError(400, 'Parameter "id" is missing or invalid');
    }

    $id   = (int) $id;
    $post = cbPostRead($pdo, $user['permission'], $id);

    if (!$post) {
        respondError(404, 'Post not found');
    }

    // Löschrecht prüfen (alle Posts des Containers oder nur eigene)
    $container = apiContainer($pdo, $user['permission'], (int) $post['containerId']);
    if( !$container ) {
        respondError(404, 'Post not found');
    }
    if( !apiHasContainerPermission($user['permission'], $container, 'delete', $post) ) {
        respondError(403, 'Not allowed to delete this post');
    }

    $permission  = $user['permission'];
    $containerId = (int) $container['id'];
    $isInTrash   = ( $post['deleted'] == 1 );
    $useTrash    = ( $container['trash'] === 'enabled' );
    $final       = ( ($_GET['final'] ?? '') === '1' );

    // Ohne Papierkorb wird immer endgültig gelöscht (wie im Backend)
    if( !$useTrash ) {
        $final = true;
    }

    // Anzahl der Unter-Posts (alle und aktive)
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) AS `all`, COALESCE(SUM(`deleted` IS NULL), 0) AS `active` FROM `". C_TABLEPREFIX ."posts` WHERE `parentId` = :postId AND `clientId` = :clientId");
        $stmt->execute([
            ':postId'   => $id,
            ':clientId' => $permission['clientId'],
        ]);
        $children = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('PDO error post.php #01: ' . $e->getMessage());
        respondError(500, 'Database error while deleting');
    }

    // In den Papierkorb verschieben ----------------------------------------------------------------
    if( !$final )
    {
        if( $isInTrash ) {
            respondError(409, 'Post is already in the trash. Add final=1 to delete it permanently.');
        }
        if( (int) $children['active'] > 0 ) {
            respondError(409, 'Post has active child posts and cannot be deleted.');
        }

        try {
            $stmt = $pdo->prepare("UPDATE `". C_TABLEPREFIX ."posts` SET `deleted` = 1, `changed` = NOW(), `changedBy` = :changedBy WHERE `id` = :postId AND `clientId` = :clientId AND `containerId` = :containerId AND `deleted` IS NULL");
            $stmt->execute([
                ':changedBy'   => $permission['ugcId'],
                ':postId'      => $id,
                ':clientId'    => $permission['clientId'],
                ':containerId' => $containerId,
            ]);
        } catch (PDOException $e) {
            error_log('PDO error post.php #02: ' . $e->getMessage());
            respondError(500, 'Post could not be moved to the trash');
        }

        if( $stmt->rowCount() !== 1 ) {
            respondError(409, 'Post could not be moved to the trash');
        }

        cbUpdateLastAction($pdo, (int) $permission['ugcId']);

        respondSuccess([
            'message' => 'Post moved to trash',
            'id'      => $id,
            'trash'   => true,
        ]);
    }

    // Endgültig löschen ----------------------------------------------------------------------------
    if( $useTrash && !$isInTrash ) {
        respondError(409, 'Move the post to the trash before deleting it permanently.');
    }
    if( (int) $children['all'] > 0 ) {
        respondError(409, 'Post has child posts and cannot be deleted permanently.');
    }

    if( !cbPostDelete($pdo, $permission, $id, $containerId) ) {
        respondError(500, 'Post could not be deleted');
    }

    cbUpdateLastAction($pdo, (int) $permission['ugcId']);

    respondSuccess([
        'message' => 'Post permanently deleted',
        'id'      => $id,
        'trash'   => false,
    ]);
}

// -----------------------------------------------------------------------
// Hilfsfunktion: Meldungen der Prüfung den Feldern zuordnen
// -----------------------------------------------------------------------

/**
 * cbValidatePost() nennt Felder als sha1('Post-ID-Feld-ID'), das passt zur Bearbeiten-Maske. Der Client bekommt die Feld-ID,
 * in Absätzen "Feld-ID.Absatz.Feld-ID".
 *
 * @param array  $errors  Meldungen aus cbValidatePost()
 * @param array  $data    Geprüfte Felder aus cbValidatePost(): [Post-ID => [Feld-ID => Feld]]
 * @param string $path    Feld und Absatz, in dem gesucht wird
 */
function apiFieldErrors(array $errors, array $data, string $path = ''): array
{
    $result = [];

    foreach( $data as $postId => $fields )
    {
        foreach( $fields as $fieldId => $field )
        {
            $message = $errors[sha1($postId .'-'. $fieldId)] ?? null;

            if( $message !== null ) {
                $result[$path . $fieldId] = $message;
            }

            if( ( $field['mode'] ?? null ) === 'embed' && is_array($field['content'] ?? null) ) {
                foreach( $field['content'] as $paragraphId => $paragraph ) {
                    $result += is_array($paragraph) ? apiFieldErrors($errors, [$paragraphId => $paragraph], "$path$fieldId.$paragraphId.") : [];
                }
            }
        }
    }

    return $result;
}

// -----------------------------------------------------------------------
// Hilfsfunktion: Zu speichernde Felder bei Updates
// -----------------------------------------------------------------------

/**
 * Beschränkt die Struktur für cbPostSave() auf die Felder, die bei einem Update gespeichert werden
 * müssen. Alle anderen Felder bleiben unberührt. Sonst würde die Validierung auch dort Werte ändern,
 * wo der Client nichts geschickt hat (z.B. Verknüpfungen auf Posts im Papierkorb entfernen).
 *
 * @param PDO   $pdo          DB-Verbindung
 * @param array $permission   Rechte aus cbPermission()
 * @param array $structure    Struktur der bearbeitbaren Felder
 * @param array $fields       Bearbeitbare Felder des Containers
 * @param array $sentFields   IDs der vom Client geschickten Felder
 * @param int   $containerId  Container-ID
 */
function apiUpdateStructure(
    PDO $pdo,
    array $permission,
    array $structure,
    array $fields,
    array $sentFields,
    int $containerId
): array
{
    $saveFields = $sentFields;

    // Felder mit aktiver Regel: Die Regel kann den Wert bei jeder Änderung neu setzen
    try {
        $stmt = $pdo->prepare("SELECT `fieldId` FROM `". C_TABLEPREFIX ."content_container_rules` WHERE `clientId` = :clientId AND `containerId` = :containerId AND `status` = 'active'");
        $stmt->execute([
            ':clientId'    => $permission['clientId'],
            ':containerId' => $containerId,
        ]);
        $saveFields = array_merge($saveFields, $stmt->fetchAll(PDO::FETCH_COLUMN));
    } catch (PDOException $e) {
        error_log('PDO error post.php #03: ' . $e->getMessage());
        respondError(500, 'Database error while saving');
    }

    // Workflow und Onlinedatum werden an Absätze vererbt
    $sentNames    = array_map(fn($fieldId) => $fields[$fieldId]['fieldname'] ?? null, $sentFields);
    $inheritsData = !empty(array_intersect(['workflow', 'onlinedate'], $sentNames));

    foreach( $fields as $fieldId => $field )
    {
        // Index-Felder werden aus den anderen Feldern berechnet
        if( $field['type'] == 'index' ) {
            $saveFields[] = $fieldId;
        }
        elseif( $inheritsData && $field['type'] == 'relation' && $field['mode'] == 'embed' && $field['inherit'] == 1 ) {
            $saveFields[] = $fieldId;
        }
    }

    foreach( $structure['fieldsets'] as $setId => $fieldset )
    {
        foreach( $fieldset['rows'] as $rowId => $row )
        {
            foreach( $row['blocks'] as $blockId => $block ) {
                $structure['fieldsets'][$setId]['rows'][$rowId]['blocks'][$blockId] = array_filter(
                    $block,
                    fn($fieldId, $key) => $key !== 'comment' && in_array($fieldId, $saveFields),
                    ARRAY_FILTER_USE_BOTH
                );
            }
        }
    }

    return $structure;
}

// -----------------------------------------------------------------------
// Hilfsfunktion: Zugriffsrechte auf einen Container prüfen
// -----------------------------------------------------------------------

/**
 * Container lesen. Im Papierkorb gilt er wie im Backend als nicht vorhanden. Die Antwort darf dann nicht anders lauten
 * als bei einer unbekannten ID.
 */
function apiContainer(PDO $pdo, array $permission, int $id): ?array
{
    $container = cbContentContainerRead($pdo, $permission, $id);

    return $container && $container['deleted'] === 0 ? $container : null;
}

/**
 * Prüft die Rechte pro Container nach denselben Regeln wie das Backend (Post\PostPolicy).
 *
 * @param array      $permission  Rechte aus cbPermission()
 * @param array      $container   Container aus apiContainer()
 * @param string     $right       'view', 'new', 'edit' oder 'delete'
 * @param array|null $post        Post aus cbPostRead() – nur für 'delete' (eigene Posts)
 */
function apiHasContainerPermission(array $permission, array $container, string $right, ?array $post = null): bool
{
    // Bearbeiten nur, wenn der Container einen Standard-Workflow hat (wie im Backend)
    if( $right === 'edit' && is_null($container['defaultWorkflow'] ?? null) ) {
        return false;
    }

    // Container mit „Auschecken erforderlich“: Änderungen nur über eine Arbeitskopie im Backend
    // (Auschecken/Einchecken gibt es in der API noch nicht)
    if( $right === 'edit' && !empty($container['checkout']) ) {
        return false;
    }

    if( $permission['type'] === 'admin' ) {
        return true;
    }

    if( $permission['type'] !== 'user' ) {
        return false;
    }

    $zone        = ($container['type'] === 'content') ? 'content' : 'media';
    $containerId = $container['id'];

    // Ohne Leserecht gibt es auch keine weiteren Rechte
    if( !in_array($containerId, (array) ($permission[$zone]['view'] ?? [])) ) {
        return false;
    }

    if( $right === 'view' ) {
        return true;
    }

    if( $right === 'delete' ) {
        if( in_array($containerId, (array) ($permission[$zone]['delete'] ?? [])) ) {
            return true;
        }
        // Eigene Posts löschen (Ersteller des Posts)
        return $post !== null
            && in_array($containerId, (array) ($permission[$zone]['deleteOwn'] ?? []))
            && $post['createdBy'] == $permission['ugcId'];
    }

    return in_array($containerId, (array) ($permission[$zone][$right] ?? []));
}
