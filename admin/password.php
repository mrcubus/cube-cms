<?php

/* Neues Passwort über einen Link aus der E-Mail setzen (Passwort vergessen oder Einladung) */

// Einstellungen laden
include_once('./include/ini.php');

// Ohne cbStatus.php: Die Seite muss ohne Anmeldung erreichbar sein
( new Cube\App($pdo, [], [], $param, $timeFormat) )->run(Cube\Login\PasswordController::class);
