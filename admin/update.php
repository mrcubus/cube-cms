<?php

/* Datenbank-Update: ausstehende Migrationen einspielen */

// Einstellungen laden
include_once('./include/ini.php');

// Ohne cbStatus.php: Die Seite muss auch bei ausstehendem Update und ohne Anmeldung erreichbar sein
( new Cube\App($pdo, [], [], $param, $timeFormat) )->run(Cube\Update\UpdateController::class);
