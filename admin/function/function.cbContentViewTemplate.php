<?php

/* Lesen-Ansicht: Template eines Beitrags */

// Zugewiesenes Template oder die Vorgabe des Containers. Aufruf: cbContentViewSelect()
function cbContentViewTemplate(
    array $context,
    array $value
): string
{
    $data = '                                                <div class="card-plaintext">'."\n";
    $templateId = array_key_first(cbContentViewTemplateOption($context, $value));

    if( !is_null($templateId) ) {
        $data .= '                                                    <p>'. cbContentViewTemplateLink($context, $templateId) ."</p>\n";
    }

    // Es ist kein Template zugewiesen, aber der Container kann eine Vorgabe haben
    elseif( !is_null($context['container']['defaultTemplate']) )
    {
        $link = cbContentViewTemplateLink($context, $context['container']['defaultTemplate']);

        if( $link !== '' ) {
            $data .= '                                                    <p>'. $link ."</p>\n";
        }
    }

    return $data .'                                                </div>'."\n";
}

// Zugewiesenes Template, wenn es für den Container noch auswählbar ist. Rückgabe: [ID => Name] oder leer
function cbContentViewTemplateOption(
    array $context,
    array $value
): array
{
    if( !isset($value['content']) ) {
        return [];
    }

    $sql = "SELECT `id`, `label` FROM `". C_TABLEPREFIX ."template` WHERE `id` = :templateId AND `type` = 'code' AND JSON_CONTAINS(`selectable`, :selectable) AND `deleted` IS NULL AND `clientId` = :clientId LIMIT 1";
    // __pre($sql, 'select', '#01 - Zugewiesenes Template auslesen');

    try {
        $stmt = $context['pdo']->prepare($sql);
        $stmt->execute([
            ':templateId' => json_decode($value['content'])[0],
            ':selectable' => $context['container']['id'],
            ':clientId' => $context['permission']['clientId']
        ]);

        return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    } catch (PDOException $e) {
        error_log('PDO error cbContentViewTemplate #01: ' . $e->getMessage());
        return [];
    }
}

// Name eines Templates, mit Link, wenn der Benutzer es öffnen darf. Leer = Template gibt es nicht
function cbContentViewTemplateLink(
    array $context,
    int|string $templateId
): string
{
    ['pdo' => $pdo, 'permission' => $permission] = $context;

    $sql = "SELECT t.`label`, tc.`deleted`, tc.`visibility` FROM `". C_TABLEPREFIX ."template` AS t LEFT JOIN `". C_TABLEPREFIX ."template_container` AS tc ON tc.`id` = t.`containerId` WHERE t.`id` = :templateId AND t.`type` = 'code' AND t.`deleted` IS NULL AND t.`clientId` = :clientId LIMIT 1";
    // __pre($sql, 'select', '#02 - Template und seinen Ordner auslesen');

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':templateId' => $templateId,
            ':clientId' => $permission['clientId']
        ]);
        $template = $stmt->fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        error_log('PDO error cbContentViewTemplate #02: ' . $e->getMessage());
        return '';
    }

    if( !$template ) {
        return '';
    }

    // Der Ordner muss sichtbar sein und darf nicht im Papierkorb liegen. Superadmins haben keinen Zugriff, Benutzer nur mit Recht.
    $mayOpen =
        $template['visibility'] == 'visible' &&
        is_null($template['deleted']) &&
        $permission['type'] != 'superadmin' &&
        ( $permission['type'] != 'user' || !empty($permission['template']['view']) );

    $label = cbHtml($template['label']);

    return $mayOpen ? '<a href="'. C_BACKEND_URL .'template?'. cbBuildQuery(['id' => $templateId]) .'">'. $label .'</a>' : $label;
}

?>
