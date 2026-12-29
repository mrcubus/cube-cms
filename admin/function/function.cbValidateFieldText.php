<?php

/* Inhalt vor dem Speichern validieren: Text und URL */

// Aufruf und Aufbau von $context und Rückgabe: siehe cbValidateField()
function cbValidateFieldText(
    array $context,  # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    array $field,    # Einstellungen des Feldes
    mixed $value     # Wert(e)
): array
{
    ['lang' => $lang, 'pdo' => $pdo, 'permission' => $permission, 'container' => $container, 'postId' => $postId, 'urlArray' => $urlArray, 'uniqueArray' => $uniqueArray] = $context;
    $data = [];

    // Wert des Feldes
    $data['content'] = $value ?? null;

    if( $field['fieldname'] == 'url' )
    {
        $data['url'] = $data['content'];

        // URL-Wert kann gleich in das umgewandelt werden, was es einmal sein wird
        $data['content'] = cbCleanString($data['content'], '/');
    }

    // Feld darf nicht leer sein
    if( $field['notEmpty'] == 1 && ( is_null($data['content']) || trim($data['content']) == '' ) )
    {
        $data['error'] = true;
        $data['errorCode'] = 37;
        $data['errorMsg'] = sprintf( $lang['content']['error'][7], $field['label'] );
    }

    // Wert vorhanden
    else
    {
        // Mindestlänge nicht erreicht
        if( !is_null($field['lengthMin']) && ( is_null($data['content']) || strlen($data['content']) < $field['lengthMin'] ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 38;
            $data['errorMsg'] = sprintf( $lang['content']['error'][15], $field['label'], $field['lengthMin'] );
        }

        // Maximallänge überschritten
        elseif( !is_null($field['lengthMax']) && !is_null($data['content']) && strlen($data['content']) > $field['lengthMax'] )
        {
            $data['error'] = true;
            $data['errorCode'] = 39;
            $data['errorMsg'] = sprintf( $lang['content']['error'][16], $field['label'], $field['lengthMax'] );
        }

        // Entspricht nicht der REGEX
        elseif( !is_null($field['regex']) && !preg_match( $field['regex'], $data['content'] ) )
        {
            $data['error'] = true;
            $data['errorCode'] = 40;
            $data['errorMsg'] = sprintf( $lang['content']['error'][5], $field['label'] );
        }

        // Spezialfall URL: Die URL gilt Container-übergreifend
        elseif( $field['fieldname'] == 'url' )
        {
            // Wird versucht den Wert innerhalb des Posts mehrmals zu vergeben, erscheint
            // eine Fehlermeldung.
            if( isset($urlArray) && in_array( $data['content'], $urlArray )  )
            {
                $data['error'] = true;
                $data['errorCode'] = 41;
                $data['errorMsg'] = sprintf( $lang['content']['error'][6], $field['label'] );
            }

            // Gibt es bereits einen aktiven Eintrag mit der URL?
            else
            {
                $sql = "SELECT `id` FROM `". C_TABLEPREFIX ."posts` WHERE `clientId` = :clientId AND `url` = :url AND `deleted` IS NULL";

                // Parameter
                $params = [
                    ':clientId' => $permission['clientId'],
                    ':url' => cbCleanString($data['content'])
                ];

                // Eigenen Post aus Abfrage ausschließen
                if( is_numeric($postId) ) {
                    $sql .= " AND `id` != :postId";

                    // Parameter
                    $params[':postId'] = $postId;
                }

                $sql .= " LIMIT 1";
                // __pre($sql, 'select', '#23 - Gibt es bereits einen aktiven Eintrag mit der URL?');

                try {
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);

                    $result = $stmt->fetch(PDO::FETCH_ASSOC);

                    // Inhalt des Feldes ist nicht einzigartig
                    if( $result )
                    {
                        $data['error'] = true;
                        $data['errorCode'] = 43;
                        $data['errorMsg'] = sprintf( $lang['content']['error'][6], $field['label'] );
                    }

                } catch (PDOException $e) {
                    error_log('PDO error: ' . $e->getMessage());
                }
            }
        }

        // Feld muss einzigartig sein
        elseif( $field['unique'] == 1 )
        {
            // Spezialfall Embed: Wird versucht einen Wert zu speichern, den es z.B. durch
            // Embeds mehrmals geben würde, erscheint eine Fehlermeldung.
            if( $field['fieldname'] != 'url' && isset($uniqueArray[$field['id']]) && in_array( $data['content'], $uniqueArray[$field['id']] )  )
            {
                $data['error'] = true;
                $data['errorCode'] = 42;
                $data['errorMsg'] = sprintf( $lang['content']['error'][6], $field['label'] );
            }

            // Gibt es bereits einen Eintrag mit diesem Wert?
            else
            {
                $sql = "SELECT c.`id` FROM `". C_TABLEPREFIX ."content` AS c LEFT JOIN `". C_TABLEPREFIX ."posts` AS p ON p.`id` = c.`postId` WHERE";

                if( is_null($data['content']) ) {
                    $sql .= " c.`content` IS NULL";
                } else {
                    $sql .= " c.`content` = :content";
                    $params[':content'] = $data['content'];
                }

                $sql .= " AND c.`clientId` = :clientId AND c.`containerId` = :containerId AND c.`fieldId` = :fieldId AND p.`workflow` != 'private'";

                // Parameter setzen
                $params[':clientId'] = $permission['clientId'];
                $params[':containerId'] = $container['id'];
                $params[':fieldId'] = $field['id'];

                // Eigenen Post aus Abfrage ausschließen
                if( is_numeric($postId) ) {
                    $sql .= " AND p.`id` != :postId";
                    $params[':postId'] = $postId;
                }

                $sql .= " LIMIT 1";
                // __pre($sql, 'select', '#24 - Gibt es bereits einen Eintrag mit diesem Wert?');

                try {
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);

                    $row = $stmt->fetch(PDO::FETCH_ASSOC);

                    // Inhalt des Feldes ist nicht einzigartig
                    if( $row )
                    {
                        $data['error'] = true;
                        $data['errorCode'] = 43;
                        $data['errorMsg'] = sprintf( $lang['content']['error'][6], $field['label'] );
                    }

                } catch (PDOException $e) {
                    error_log('PDO error: ' . $e->getMessage());
                }
            }
        }
    }

    return $data;
}

?>
