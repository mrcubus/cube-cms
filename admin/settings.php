<?php

/* EINSTELLUNGEN: Startseite */

// Einstellungen laden
include_once('./include/ini.php');

// Prüfen, ob Benutzer eingeloggt ist
include_once(C_BACKEND_PATH .'function/function.cbStatus.php');

// Zugriff prüfen und Antwort erzeugen
( new Cube\App($pdo, $permission, $lang, $param, $timeFormat) )->run(Cube\Settings\SettingsController::class);
