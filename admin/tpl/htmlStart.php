<!DOCTYPE html>
<html lang="<?php echo $lang['htmlLang']; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<?php // Der Mandant steht vorn, damit sich mehrere Tabs unterscheiden lassen. Ohne Anmeldung gibt es keinen. ?>
<title><?php echo cbHtml(( isset($permission['clientId'], $permission['clients'][$permission['clientId']]) ? $permission['clients'][$permission['clientId']] .' – ' : '' ) . $lang['cmsName']); ?></title>

<!-- CSS -->
<link rel="stylesheet" href="<?php echo C_BACKEND_URL; ?>css/style.css">
<!-- <link rel="stylesheet" href="../../../cube2026/css/style.css"> -->
<link rel="stylesheet" href="<?php echo C_BACKEND_URL; ?>css/featherlight.css">
<link rel="stylesheet" href="<?php echo C_BACKEND_URL; ?>css/fonts.css">

<!-- JavaScript -->
<script src="<?php echo C_BACKEND_URL; ?>js/jquery-3.7.1.min.js"></script>
<script src="<?php echo C_BACKEND_URL; ?>js/imask.js"></script>
<script src="<?php echo C_BACKEND_URL; ?>js/jquery-ui.min.js"></script>
<script src="<?php echo C_BACKEND_URL; ?>js/featherlight.js"></script>
<script src="<?php echo C_BACKEND_URL; ?>js/Sortable.min.js"></script>

<?php

// CKEditor nur laden, wenn man im Artikel-Bereich ist.
$hasEditor = isset($zone) && in_array( $zone, ['content', 'media'] ) && ( in_array( $param['action'], ['edit', 'new'] ) || !empty($param['id']) );

?>
<script type="importmap" nonce="<?php echo Cube\Http\ContentSecurityPolicy::nonce(); ?>"><?php echo Cube\View\ImportMap::json(C_BACKEND_PATH, C_BACKEND_URL, $hasEditor); ?></script>
<?php

if( isset($zone) )
{
    if( $hasEditor )
    { ?>

<!-- CKEditor -->
<link href="<?php echo C_BACKEND_URL; ?>js/ckeditor5/ckeditor5.css" rel="stylesheet">

<!-- Leaflet (Karten) -->
<link rel="stylesheet" href="<?php echo C_BACKEND_URL; ?>js/leaflet/leaflet.css">
<script src="<?php echo C_BACKEND_URL; ?>js/leaflet/leaflet.js"></script>

<?php
    }

    // CodeMirror nur laden, wenn man im Bereich "Template" oder "Regeln" ist.
    if( in_array( $zone, array('content', 'rule', 'template') ) && in_array( $param['action'], array('edit', 'new', 'newTemplate') ) )
    {
?>
<!-- ACE Editor -->
<script src="<?php echo C_BACKEND_URL; ?>js/ace/ace.js"></script>

<?php
    }
}
?>
<!-- Favicon -->
<link rel="shortcut icon" href="<?php echo C_BACKEND_URL; ?>img/favicon.png">

</head>
<?php

// Für js/page/client.js: Mandant dieser Seite und Hinweis, wenn ein anderer Tab wechselt. Nur nötig, wenn es mehrere gibt.
$hasClients = isset($permission['clientId'], $permission['clients'][$permission['clientId']]) && count($permission['clients']) > 1;

?>
<body<?php if( $hasClients ) { ?> data-client="<?php echo cbHtml(json_encode( ['id' => (string)$permission['clientId'], 'name' => $permission['clients'][$permission['clientId']], 'text' => $lang['clientSwitch']['otherTab']] )); ?>"<?php } ?> data-logged-out="<?php echo cbHtml($lang['login']['sessionExpired']); ?>" data-form-unsaved="<?php echo cbHtml(json_encode( $lang['formUnsaved'] + ['close' => $lang['closeModal']] )); ?>" data-reorder="<?php echo cbHtml(json_encode( ['move' => $lang['aria']['move'], 'moved' => $lang['aria']['moved']] )); ?>">

<noscript id="jsalert">
  <p><?php echo cbHtml($lang['jsDeactivated'] ); ?></p>
</noscript>

