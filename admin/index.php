<?php

/* Anmelden und Abmelden */

// Einstellungen laden
include_once('./include/ini.php');

// Ohne cbStatus.php: Die Seite muss ohne Anmeldung erreichbar sein
( new Cube\App($pdo, [], [], $param, $timeFormat) )->run(Cube\Login\LoginController::class);
