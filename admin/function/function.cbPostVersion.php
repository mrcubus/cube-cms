<?php

include_once(__DIR__ .'/function.cbTransaction.php');
include_once(__DIR__ .'/function.cbPostState.php');

/* Versionsverlauf: früherer Stand eines Beitrags */

// Aufbau:
//   cbPostVersionSave()      Speichert einen Beitrag und sichert vorher den bisherigen Stand als Version
//   cbPostVersionSnapshot()  Beitrag mit allen Feldern, Absätzen und Verknüpfungen als Array
// Ansehen und Wiederherstellen: function.cbPostVersionView.php
//
// Eine Version enthält alles, was zum Lesen nötig ist, auch Name, Bezeichnung und Typ der Felder. Felder, Struktur und
// verknüpfte Beiträge können sich danach ändern oder gelöscht werden. Dateien werden nicht gesichert, nur ihr Pfad.

// Feldtypen ohne eigenen Inhalt oder mit berechnetem Inhalt
const C_POST_VERSION_SKIP = ['action', 'headline', 'index', 'note', 'search', 'thumbnail'];



/* Speichern und den bisherigen Stand sichern */

// Alle Stellen, die einen vorhandenen Beitrag überschreiben, speichern über diese Funktion. Gesichert wird nur, wenn der
// Container Versionen vorsieht und sich der Beitrag durch $save tatsächlich geändert hat.
//
// $new:  Neue Version gewünscht? Zählt nur bei „optional“. null = Standard des Containers
// $save: Rückgabe wie cbPostSave() (false = Fehler)
//
// Rückgabe: Ergebnis von $save, false auch dann, wenn die Version nicht gesichert werden konnte (nichts gespeichert)
function cbPostVersionSave(
    PDO $pdo,
    array $permission,
    array $container,
    int $postId,
    ?bool $new,
    callable $save
): mixed
{
    $mode = $container['versionControl'] ?? 'disabled';

    if( $mode != 'forced' && !( $mode == 'optional' && ( $new ?? ( $container['versionControlDefault'] ?? null ) == 'new' ) ) ) {
        return $save();
    }

    try {
        return cbTransaction($pdo, function() use ( $pdo, $permission, $container, $postId, $save ): mixed
        {
            $clientId = (int)$permission['clientId'];

            // Sperrt den Beitrag bis zum Ende der Transaktion
            $before = cbPostState($pdo, $clientId, $postId, true);
            $snapshot = is_null($before) ? null : cbPostVersionSnapshot($pdo, $clientId, $postId);

            $result = $save();

            if( $result === false ) {
                throw new cbSaveException('Beitrag wurde nicht gespeichert');
            }

            if( !is_null($snapshot) && !cbPostStateSame($before, cbPostState($pdo, $clientId, $postId, true)) ) {
                cbPostVersionInsert($pdo, $clientId, $postId, $snapshot, (int)( $container['maxVersions'] ?? 0 ));
            }

            return $result;
        });

    } catch (cbSaveException | PDOException | JsonException $e) {
        error_log('cbPostVersionSave: '. $e->getMessage());
        return false;
    }
}

// Version anlegen und die ältesten entfernen. Nur innerhalb der Transaktion von cbPostVersionSave() aufrufen.
function cbPostVersionInsert( PDO $pdo, int $clientId, int $postId, array $snapshot, int $max ): void
{
    // Es werden immer nur die ältesten Versionen gelöscht, eine Nummer kommt deshalb nie zweimal vor
    $stmt = $pdo->prepare("SELECT COALESCE(MAX(`version`), 0) + 1 FROM `". C_TABLEPREFIX ."post_version` WHERE `postId` = :postId");
    $stmt->execute([':postId' => $postId]);
    $version = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("INSERT INTO `". C_TABLEPREFIX ."post_version` SET `clientId` = :clientId, `postId` = :postId, `containerId` = :containerId, `version` = :version, `title` = :title, `data` = :data, `changed` = :changed, `changedBy` = :changedBy, `created` = NOW()");
    $stmt->execute([
        ':clientId' => $clientId,
        ':postId' => $postId,
        ':containerId' => $snapshot['post']['containerId'],
        ':version' => $version,
        ':title' => $snapshot['post']['title'],
        ':data' => json_encode($snapshot['post'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR),
        ':changed' => $snapshot['changed'],
        ':changedBy' => $snapshot['changedBy']
    ]);

    if( $max > 0 ) {
        $stmt = $pdo->prepare("DELETE FROM `". C_TABLEPREFIX ."post_version` WHERE `postId` = :postId AND `version` <= :version");
        $stmt->execute([':postId' => $postId, ':version' => $version - $max]);
    }
}



/* Aktuellen Stand eines Beitrags auslesen */

// Unabhängig von Rechten und Struktur, die Rechte gelten beim Anzeigen.
//
// Rückgabe: ['post' => Beitrag, 'changed' => letzte Änderung, 'changedBy' => ugcId], null = Beitrag nicht vorhanden.
// Die letzte Änderung kann auch die eines Absatzes sein. Wirft bei Datenbankfehlern.
//
// Beitrag (Absätze haben denselben Aufbau):
//   ['id', 'containerId', 'title', 'url', 'workflow', 'online', 'offline',
//    'fields' => [fieldId => ['fieldname', 'label', 'type', 'mode', 'content' und je nach Typ:
//        'lat', 'lng', 'zoom'                                            Koordinaten
//        'rte'                                                           Text mit Formatierung
//        'text'                                                          Auswahl: Bezeichnungen der gewählten Werte
//        'targets' => [['id', 'containerId', 'title'], ...]              Links, Relationen
//        'posts' => [Beitrag, ...]                                       Absätze
//    ]]]
// Leere Felder sind enthalten. Fehlt ein Feld, gab es es noch nicht.
function cbPostVersionSnapshot( PDO $pdo, int $clientId, int $postId ): ?array
{
    $posts = [];
    $content = [];
    $relations = [];
    $fields = [];   # [containerId => [fieldId => Feld]]
    $ids = [$postId];

    // Beitrag, danach seine Absätze, deren Absätze usw.
    while( !empty($ids) )
    {
        $placeholders = implode(', ', array_fill(0, count($ids), '?'));

        $stmt = $pdo->prepare("SELECT `id`, `containerId`, `title`, `url`, `workflow`, `online`, `offline`, `changed`, `changedBy`, `created`, `createdBy` FROM `". C_TABLEPREFIX ."posts` WHERE `id` IN(". $placeholders .") AND `clientId` = ?");
        $stmt->execute([...$ids, $clientId]);

        foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row )
        {
            $posts[(int)$row['id']] = $row;
            $containerId = (int)$row['containerId'];

            if( !isset($fields[$containerId]) )
            {
                $stmtFields = $pdo->prepare("SELECT `id`, `fieldname`, `label`, `type`, `mode`, `rte`, `selectItems` FROM `". C_TABLEPREFIX ."fields` WHERE `containerId` = :containerId AND `clientId` = :clientId ORDER BY `id`");
                $stmtFields->execute([':containerId' => $containerId, ':clientId' => $clientId]);
                $fields[$containerId] = [];

                foreach( $stmtFields->fetchAll(PDO::FETCH_ASSOC) as $field ) {
                    if( !in_array($field['type'], C_POST_VERSION_SKIP) && !in_array($field['fieldname'], ['changed', 'changedBy', 'created', 'createdBy', 'id']) ) {
                        $fields[$containerId][(int)$field['id']] = $field;
                    }
                }
            }
        }

        $stmt = $pdo->prepare("SELECT `postId`, `fieldId`, `content`, `lat`, `lng`, `zoom` FROM `". C_TABLEPREFIX ."content` WHERE `postId` IN(". $placeholders .") AND `clientId` = ? AND `fieldId` IS NOT NULL ORDER BY `id`");
        $stmt->execute([...$ids, $clientId]);

        foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row ) {
            $content[(int)$row['postId']][(int)$row['fieldId']] = $row;
        }

        $stmt = $pdo->prepare("SELECT r.`postId`, r.`fieldId`, r.`targetId`, p.`containerId`, p.`title` FROM `". C_TABLEPREFIX ."relation` AS r INNER JOIN `". C_TABLEPREFIX ."posts` AS p ON p.`id` = r.`targetId` AND p.`clientId` = ? WHERE r.`postId` IN(". $placeholders .") ORDER BY r.`order`, r.`id`");
        $stmt->execute([$clientId, ...$ids]);
        $ids = [];

        foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row )
        {
            $sourceId = (int)$row['postId'];
            $targetId = (int)$row['targetId'];
            $relations[$sourceId][(int)$row['fieldId']][$targetId] = ['id' => $targetId, 'containerId' => (int)$row['containerId'], 'title' => $row['title']];
            $field = $fields[(int)( $posts[$sourceId]['containerId'] ?? 0 )][(int)$row['fieldId']] ?? null;

            if( $field && $field['type'] == 'relation' && $field['mode'] == 'embed' && !isset($posts[$targetId]) ) {
                $ids[$targetId] = $targetId;
            }
        }
        $ids = array_values($ids);
    }

    if( !isset($posts[$postId]) ) {
        return null;
    }

    // Namen der Templates
    $templates = [];
    $stmt = $pdo->prepare("SELECT `id`, `label` FROM `". C_TABLEPREFIX ."template` WHERE `clientId` = :clientId");
    $stmt->execute([':clientId' => $clientId]);
    foreach( $stmt->fetchAll(PDO::FETCH_ASSOC) as $row ) {
        $templates[(string)$row['id']] = $row['label'];
    }

    // Zusammensetzen. $parents verhindert eine Endlosschleife, falls ein Absatz sich selbst enthält.
    $build = function( int $id, array $parents ) use ( &$build, $posts, $content, $relations, $fields, $templates ): array
    {
        $post = array_intersect_key($posts[$id], array_flip(['id', 'containerId', 'title', 'url', 'workflow', 'online', 'offline']));
        $post['id'] = $id;
        $post['containerId'] = (int)$post['containerId'];
        $post['fields'] = [];
        $parents[] = $id;

        foreach( $fields[$post['containerId']] as $fieldId => $field )
        {
            $row = $content[$id][$fieldId] ?? [];
            $data = ['fieldname' => $field['fieldname'], 'label' => $field['label'], 'type' => $field['type'], 'mode' => $field['mode'], 'content' => $row['content'] ?? null];

            if( $field['type'] == 'text' && !is_null($field['rte']) ) {
                $data['rte'] = true;
            }
            elseif( $field['type'] == 'coordinates' ) {
                $data += ['lat' => $row['lat'] ?? null, 'lng' => $row['lng'] ?? null, 'zoom' => $row['zoom'] ?? null];
            }
            elseif( $field['type'] == 'select' ) {
                $data['text'] = cbPostVersionSelectText($data['content'], $field['fieldname'] == 'template' ? $templates : cbPostVersionSelectItems($field['selectItems']));
            }
            elseif( $field['type'] == 'relation' && $field['mode'] == 'embed' )
            {
                $data['posts'] = [];

                foreach( array_keys($relations[$id][$fieldId] ?? []) as $targetId ) {
                    if( isset($posts[$targetId]) && !in_array($targetId, $parents, true) ) {
                        $data['posts'][] = $build($targetId, $parents);
                    }
                }
            }
            elseif( in_array($field['type'], ['link', 'relation']) ) {
                $data['targets'] = array_values($relations[$id][$fieldId] ?? []);
            }

            $post['fields'][$fieldId] = $data;
        }

        return $post;
    };

    // Letzte Änderung am Beitrag oder an einem seiner Absätze
    $changed = $posts[$postId]['changed'] ?? $posts[$postId]['created'];
    $changedBy = is_null($posts[$postId]['changed']) ? $posts[$postId]['createdBy'] : $posts[$postId]['changedBy'];

    foreach( $posts as $post ) {
        if( !is_null($post['changed']) && $post['changed'] > $changed ) {
            $changed = $post['changed'];
            $changedBy = $post['changedBy'];
        }
    }

    return ['post' => $build($postId, []), 'changed' => $changed, 'changedBy' => $changedBy];
}

// Auswahlmöglichkeiten eines Feldes (je Zeile „Wert = Bezeichnung“)
function cbPostVersionSelectItems( ?string $items ): array
{
    $options = [];

    foreach( explode("\n", (string)$items) as $line ) {
        [$key, $value] = array_map('trim', explode('=', $line, 2) + [1 => '']);
        $options[$key] = ( $value === '' ) ? $key : $value;
    }

    return $options;
}

// Bezeichnungen der gewählten Werte
function cbPostVersionSelectText( ?string $content, array $options ): string
{
    $selected = is_string($content) ? json_decode($content, true) : null;

    return implode(', ', array_map(fn($value) => $options[(string)$value] ?? (string)$value, array_filter((array)$selected, 'is_scalar')));
}

?>
