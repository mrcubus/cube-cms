<!DOCTYPE html>
<html lang="<?php echo $lang['htmlLang']; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo cbHtml($lang['cmsName'] ); ?></title>

<!-- CSS -->
<link rel="stylesheet" href="<?php echo C_BACKEND_URL; ?>css/style.css">
<!-- <link rel="stylesheet" href="../../../cube2026/css/style.css"> -->
<link rel="stylesheet" href="<?php echo C_BACKEND_URL; ?>css/featherlight.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Roboto+Mono&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">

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

<!-- OpenStreetMap -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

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
<body data-logged-out="<?php echo cbHtml($lang['login']['sessionExpired']); ?>" data-form-unsaved="<?php echo cbHtml(json_encode( $lang['formUnsaved'] + ['close' => $lang['closeModal']] )); ?>" data-reorder="<?php echo cbHtml(json_encode( ['move' => $lang['aria']['move'], 'moved' => $lang['aria']['moved']] )); ?>">

<noscript id="jsalert">
  <p><?php echo cbHtml($lang['jsDeactivated'] ); ?></p>
</noscript>

