<?php

include_once(__DIR__ .'/function.cbTransaction.php');

/* Prüfen, ob sich ein Beitrag seit dem Öffnen geändert hat (Schutz vor gegenseitigem Überschreiben) */

// Der Beitrag wurde inzwischen geändert, es wird nichts gespeichert
class cbPostConflictException extends RuntimeException
{
    public ?string $state = null;  # aktueller Stand
}

/* Stand eines Beitrags als Prüfsumme */

// Enthält den Beitrag mit allen Absätzen, Inhalten und Verknüpfungen. Der Zeitpunkt der letzten Änderung reicht nicht:
// Er ändert sich nicht, wenn ein Absatz einzeln bearbeitet oder von einem anderen Beitrag aus verknüpft wird.
// Hinten steht er trotzdem (nach dem Bindestrich), damit cbPostConflict() weiß, ob "geändert von" dazu passt. Beim
// Vergleich zählt er nicht: Speichern ohne Änderung ist kein Konflikt.
//
// $lock: Beitrag bis zum Ende der Transaktion sperren und den neuesten Stand lesen. Dann muss der Aufruf vor allen
//        anderen Abfragen der Transaktion stehen, damit auch diese den Stand nach der Sperre sehen.
//
// Rückgabe: null, wenn es den Beitrag nicht gibt. Wirft bei Datenbankfehlern.
function cbPostState(
    PDO $pdo,
    int $clientId,
    int $postId,
    bool $lock = false
): ?string
{
    $forUpdate = $lock ? ' FOR UPDATE' : '';
    $data = [];
    $changed = null;
    $ids = [$postId];
    $embedFields = null;

    // Beitrag, danach seine Absätze, deren Absätze usw.
    while( !empty($ids) )
    {
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        $stmt = $pdo->prepare("SELECT `id`, `deleted`, `parentId`, `title`, `url`, `templateId`, `workflow`, `online`, `offline`, `changed` FROM `". C_TABLEPREFIX ."posts` WHERE `id` IN(". $placeholders .") AND `clientId` = ? ORDER BY `id`". $forUpdate);
        $stmt->execute([...$ids, $clientId]);

        foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row )
        {
            if( (int)$row['id'] === $postId ) {
                $changed = $row['changed'];
            }
            unset($row['changed']);
            $data['post'][(int)$row['id']] = array_map('strval', $row);
        }

        if( !isset($data['post'][$postId]) ) {
            return null;
        }

        // Berechnete Felder (Index, Vorschaubilder) folgen aus den anderen. Leere Zeilen legt cbPostSave() auch bei
        // verknüpften Beiträgen an, sie sind keine Änderung.
        $stmt = $pdo->prepare("SELECT `postId`, `fieldId`, `type`, `content`, `hash`, `lat`, `lng`, `zoom`, `focus` FROM `". C_TABLEPREFIX ."content` WHERE `postId` IN(". $placeholders .") AND `clientId` = ? ORDER BY `postId`, `fieldId`, `id`". $forUpdate);
        $stmt->execute([...$ids, $clientId]);

        foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row )
        {
            $values = array_map('strval', array_slice($row, 3));

            if( !in_array($row['type'], ['index', 'thumbnail']) && implode('', $values) !== '' ) {
                $data['content'][] = [(int)$row['postId'], (int)$row['fieldId'], $values];
            }
        }

        // Felder, in denen Absätze stecken
        if( is_null($embedFields) ) {
            $stmt = $pdo->prepare("SELECT `id` FROM `". C_TABLEPREFIX ."fields` WHERE `clientId` = ? AND `type` = 'relation' AND `mode` = 'embed'". ( $lock ? ' LOCK IN SHARE MODE' : '' ));
            $stmt->execute([$clientId]);
            $embedFields = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        }

        $stmt = $pdo->prepare("SELECT `postId`, `fieldId`, `targetId`, `order` FROM `". C_TABLEPREFIX ."relation` WHERE `postId` IN(". $placeholders .") ORDER BY `postId`, `fieldId`, `order`, `targetId`, `id`". $forUpdate);
        $stmt->execute($ids);
        $ids = [];

        foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row )
        {
            $row = array_map('intval', $row);
            $data['relation'][] = array_values($row);

            if( in_array($row['fieldId'], $embedFields, true) && !isset($data['post'][$row['targetId']]) ) {
                $ids[$row['targetId']] = $row['targetId'];
            }
        }
        $ids = array_values($ids);
    }

    // Mit geheimem Schlüssel, damit sich aus der Prüfsumme keine ausgeblendeten Felder erraten lassen
    return hash_hmac('sha256', json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR), C_SALT2) .'-'. preg_replace('/\D/', '', (string)$changed);
}

/* Beitrag sperren und abbrechen, wenn er nicht mehr den erwarteten Stand hat */

// Nur innerhalb einer Transaktion aufrufen. $expected: Stand (cbPostState), fehlt er, gilt das als Konflikt.
// Wirft cbPostConflictException oder PDOException.
function cbPostStateRequire(
    PDO $pdo,
    int $clientId,
    int $postId,
    ?string $expected
): void
{
    $state = cbPostState($pdo, $clientId, $postId, true);

    if( is_null($state) || !cbPostStateSame($expected, $state) ) {
        $conflict = new cbPostConflictException('Beitrag wurde inzwischen geändert');
        $conflict->state = $state;
        throw $conflict;
    }
}

// Gleicher Inhalt? Der Zeitpunkt hinter dem Bindestrich zählt nicht.
function cbPostStateSame( ?string $a, ?string $b ): bool
{
    return strtok((string)$a, '-') === strtok((string)$b, '-');
}

/* Vom Browser geschickter Stand (state, stateAccept): null, wenn er fehlt oder kein Stand sein kann */
function cbPostStateInput( mixed $value ): ?string
{
    return ( is_string($value) && preg_match('/^[0-9a-f]{64}-\d{0,20}$/D', $value) ) ? $value : null;
}

/* Speichern nur, wenn der Beitrag noch den erwarteten Stand hat */

// $save läuft in derselben Transaktion wie der Vergleich, der Beitrag ist dabei gesperrt. So kommt auch bei
// gleichzeitigem Speichern nur einer durch.
//
// $expected: Stand beim Öffnen (cbPostState). Fehlt er, gilt das als Konflikt.
// $save:     Rückgabe wie cbPostSave() (false = Fehler)
//
// Rückgabe: Ergebnis von $save. Wirft cbPostConflictException, wenn der Beitrag inzwischen geändert wurde.
function cbPostSaveIfUnchanged(
    PDO $pdo,
    int $clientId,
    int $postId,
    ?string $expected,
    callable $save
): int|string|false|null
{
    try {
        return cbTransaction($pdo, function() use ( $pdo, $clientId, $postId, $expected, $save ): int|string|null
        {
            cbPostStateRequire($pdo, $clientId, $postId, $expected);

            $result = $save();

            if( $result === false ) {
                throw new cbSaveException('Beitrag wurde nicht gespeichert');
            }

            return $result;
        });

    } catch (cbSaveException | PDOException $e) {
        error_log('cbPostSaveIfUnchanged: '. $e->getMessage());
        return false;
    }
}

/* Wer hat den Beitrag zuletzt geändert? */

// Rückgabe: ['date' => Zeitpunkt|null, 'name' => geändert von|null, 'own' => von einem selbst?]
//           Nur ausgefüllt, wenn die Angaben zum Unterschied zwischen $expected und $state passen
function cbPostChangedBy(
    PDO $pdo,
    array $permission,
    int $postId,
    ?string $expected,
    ?string $state
): array
{
    $changed = ['date' => null, 'name' => null, 'own' => false];

    if( substr(strrchr((string)$expected, '-') ?: '', 1) !== substr(strrchr((string)$state, '-') ?: '', 1) )
    {
        try {
            $stmt = $pdo->prepare("SELECT p.`changed`, p.`changedBy`, u.`firstname`, u.`lastname` FROM `". C_TABLEPREFIX ."posts` AS p LEFT JOIN `". C_TABLEPREFIX ."user_group_client` AS ugc ON ugc.`id` = p.`changedBy` LEFT JOIN `". C_TABLEPREFIX ."user` AS u ON u.`id` = ugc.`userId` WHERE p.`id` = :postId AND p.`clientId` = :clientId");
            $stmt->execute([':postId' => $postId, ':clientId' => $permission['clientId']]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if( $row && !is_null($row['changed']) ) {
                $changed['date'] = $row['changed'];
                $changed['name'] = trim( ( $row['firstname'] ?? '' ) .' '. ( $row['lastname'] ?? '' ) ) ?: null;
                $changed['own'] = ( (int)$row['changedBy'] === (int)$permission['ugcId'] );
            }
        } catch (PDOException $e) {
            error_log('PDO error cbPostState #01: ' . $e->getMessage());
        }
    }

    return $changed;
}

/* Angaben für die Meldung im Formular */

// $expected: Stand beim Öffnen, $state: aktueller Stand (cbPostConflictException)
// $copy:     Eingaben (cbValidatePost)
//
// Rückgabe: ['state' => aktueller Stand, 'date' => Zeitpunkt|null, 'name' => geändert von|null, 'own' => von einem selbst?,
//            'fields' => [fieldId => gespeicherter Wert als Text oder null, wenn er sich nicht als Text zeigen lässt]]
//           Zeitpunkt und Name nur, wenn sie zur Änderung passen
function cbPostConflict(
    array $lang,
    PDO $pdo,
    array $permission,
    int $postId,
    ?string $expected,
    ?string $state,
    array $copy,
    array $allFields,
    array $allStructure
): array
{
    include_once C_BACKEND_PATH .'function/function.cbPostChanges.php';
    include_once C_BACKEND_PATH .'function/function.cbContentContainerContent.php';

    $conflict = ['state' => $state, 'fields' => []] + cbPostChangedBy($pdo, $permission, $postId, $expected, $state);

    // Unterschiede zwischen dem gespeicherten Beitrag und den Eingaben. Lässt er sich nicht lesen, bleibt es beim Hinweis
    try {
        $live = cbContentContainerContent($lang, $pdo, $permission, $postId, 'view');
    } catch( PDOException $e ) {
        error_log('PDO error cbPostConflict: '. $e->getMessage());
        return $conflict;
    }

    foreach( cbPostChanges($lang, $pdo, $permission, $live, $copy, $allFields['view'], $allStructure['view'] ?? null) as $fieldId => $change )
    {
        $field = $allFields['view'][$fieldId];
        $content = $live[$fieldId]['content'] ?? null;
        $conflict['fields'][$fieldId] = null;

        if( in_array($field['type'], ['text', 'integer', 'float']) && ( is_null($content) || is_scalar($content) ) )
        {
            $value = (string)$content;

            // Formatierter Text: nur der sichtbare Inhalt
            if( !is_null($field['rte'] ?? null) ) {
                $value = html_entity_decode( strip_tags( preg_replace('/<(br|\/p|\/li|\/h\d)\b[^>]*>/i', ' ', $value) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
            }
            $conflict['fields'][$fieldId] = mb_strimwidth( trim( preg_replace('/\s+/u', ' ', $value) ?? '' ), 0, 300, ' …', 'UTF-8' );
        }
    }

    return $conflict;
}

?>
