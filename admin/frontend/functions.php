<?php

/* Alle Funktionen, die Templates der Website aufrufen können, eingebunden in index.php */

include_once C_BACKEND_PATH . 'function/function.cbBuildQuery.php';
include_once C_BACKEND_PATH . 'function/function.cbHtml.php';

include_once __DIR__ . '/function.cbState.php';
include_once __DIR__ . '/function.cbOutput.php';

// Inhalte ausgeben
include_once __DIR__ . '/function.cbData.php';
include_once __DIR__ . '/function.cbRaw.php';
include_once __DIR__ . '/function.cbSubstrFullwords.php';

// Adresse der Website
include_once __DIR__ . '/function.cbClientUrl.php';

// Templates und Listen
include_once __DIR__ . '/function.cbList.php';
include_once __DIR__ . '/function.cbPagination.php';
include_once __DIR__ . '/function.cbTemplate.php';
