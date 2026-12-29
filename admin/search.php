<?php

/* Globale Suche: Suchfeld im Kopf */

// Einstellungen
include_once('./include/ini.php');

// Login-Status
include_once(C_BACKEND_PATH .'function/function.cbStatus.php');

( new Cube\App($pdo, $permission, $lang, $param, $timeFormat) )->run(Cube\GlobalSearch\SearchController::class);
