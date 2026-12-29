<?php

/* EINSTELLUNGEN: Ordner für Regeln */

// Einstellungen
include_once('./include/ini.php');

// Login-Status
include_once(C_BACKEND_PATH .'function/function.cbStatus.php');

( new Cube\App($pdo, $permission, $lang, $param, $timeFormat) )->run(Cube\RuleFolder\RuleFolderController::class);
