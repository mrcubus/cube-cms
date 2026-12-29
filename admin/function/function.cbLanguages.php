<?php

/* Verfügbare und aktivierte Backend-Sprachen auslesen */

function cbLanguages(
    PDO $pdo
)
{
    // Verfügbare und aktivierte Backend-Sprachen auslesen
    try {
        $sql = "SELECT `id`, `htmlLang`, `name` FROM `". C_TABLEPREFIX ."languages` WHERE `status` = 1 ORDER BY `name` ASC;";
        // __pre($sql, 'select', '#01 - Verfügbare und aktivierte Backend-Sprachen auslesen');

        $stmt = $pdo->query($sql);
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $languages = [];
        foreach( $result as $key => $language )
        {
            // Sprache nur als Verfügbar ausgeben, wenn die Sprachdatei vorhanden ist
            if( file_exists( C_BACKEND_PATH . 'lang/' . $language['htmlLang'] . '/language.php' ) ) {
                $languages[$language['id']] = $language['name'];
            }
        }

        return $languages;
    } catch (PDOException $e) {
        error_log('PDO error: ' . $e->getMessage());
        // __pre('Es ist ein technischer Fehler aufgetreten.', 'data');
    }
}

?>