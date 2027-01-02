<?php

/* Anmeldung prüfen. Wird auf jeder Seite des Backends nach ini.php eingebunden und stellt $permission, $lang und $timeFormat bereit. */

// Ausgabe sofort abbrechen, wenn der Installationsordner noch vorhanden ist
if( is_dir(C_BACKEND_PATH .'install/') )
{
    echo cbHtml('The installation folder is still present and urgently needs to be deleted!');
    exit;
}

$signedIn = ( new Cube\Login\SessionGuard($pdo) )->check();

// Nicht angemeldet, technischer Fehler oder zuerst die Zwei-Faktor-Anmeldung einrichten
if( $signedIn instanceof Cube\Http\Response )
{
    $signedIn->send();
    exit;
}

$permission = $signedIn->permission;
$lang = $signedIn->lang;
$timeFormat = $signedIn->timeFormat;

// Feste Felder heißen in jeder Sprache anders
Cube\Field\FieldLabel::useLanguage($lang);

unset($signedIn);

?>