<?php

/* Geänderte E-Mail-Adresse über einen Link aus der E-Mail bestätigen */

// Einstellungen laden
include_once('./include/ini.php');

// Ohne cbStatus.php: Die Seite muss ohne Anmeldung erreichbar sein
( new Cube\App($pdo, [], [], $param, $timeFormat) )->run(Cube\Login\EmailConfirmController::class);
