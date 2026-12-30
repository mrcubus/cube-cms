<?php

/* Bearbeiten-Maske: Aktion */

// Gibt das HTML des Feldes samt Rahmen und Label zurück. Aufruf und Aufbau von $context: siehe cbContentEdit()
function cbContentEditAction(
    array $context,       # Umgebung: Sprache, DB-Verbindung, Beitrag usw.
    int|string $fieldId,  # Feld-ID
    array $field,         # Einstellungen des Feldes
    array $value          # Inhalt und Meldungen des Feldes
): string
{
    ['lang' => $lang, 'permission' => $permission, 'zone' => $zone, 'container' => $container, 'path' => $path] = $context;
    $data = '';

    include_once C_BACKEND_PATH .'function/function.cbFormHash.php';

    $action = !empty($field['action']) ? json_decode($field['action'], true) : [];
    $buttonLabel = !empty($action['buttonLabel']) ? $action['buttonLabel'] : $field['label'];

    $text = ['run' => $lang['fieldAction']['run'], 'error' => $lang['fieldAction']['errorRequest'], 'access' => $lang['fieldAction']['errorAccess']];

    $data .= '                                        <div class="card-field'. ( $field['displayLabel'] == 'row' ? ' card-field-inline' : '' ) .'" data-field-id="'. $fieldId .'">
                                            <div class="card-label">'. cbHelpLabel( $lang, '<span class="label">'. cbHtml($field['label']) .'</span>', (string)$field['label'], cbFieldHelpHtml($field['help'] ?? null) ) . ( !empty($field['note']) ? '<p>'. cbHtml($field['note']) .'</p>' : '' ) .'</div>
                                            <div class="card-content">
                                                <div class="card-action"'. cbPart('fieldAction', ['url' => C_BACKEND_URL .'ajax/fieldAction.php', 'text' => $text]) .'>
                                                    <button type="button" class="btn btn-blue _fieldAction" data-field="'. $fieldId .'" data-container="'. (int) $container['id'] .'" data-zone="'. cbHtml($zone) .'" data-prefix="'. cbHtml( 'content'. ( !empty($path) ? cbContentPath($path) : '' ) ) .'" data-hash="'. cbFormHash($zone, 'fieldAction', (string) $fieldId, $permission['ugcId']) .'">'. cbHtml($buttonLabel) .'</button>
                                                    <span class="card-action-message" aria-live="polite"></span>
                                                </div>
                                            </div>
                                        </div>'."\n";

    return $data;
}

?>
