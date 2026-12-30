<!DOCTYPE html>
<html lang="de-DE">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<?php if( $progress ) { ?>
<meta http-equiv="refresh" content="0; URL=<?php echo $nextUrl; ?>">
<?php } ?>
<title>Rebuild thumbnails</title>
<link rel="stylesheet" href="<?php echo C_BACKEND_URL; ?>css/style.css">
</head>
<body>
<div id="rebuild">
    <div class="hl">
        <div class="loading">
<?php if( $progress ) { ?>
            <svg width="24" height="24" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <style>.spinner{transform-origin:center;animation:spinner .75s infinite linear}@keyframes spinner{100%{transform:rotate(360deg)}}</style>
                <path fill="#8ebfec" d="M12,1A11,11,0,1,0,23,12,11,11,0,0,0,12,1Zm0,19a8,8,0,1,1,8-8A8,8,0,0,1,12,20Z" opacity=".25"/>
                <path fill="#066fd1" d="M12,4a8,8,0,0,1,7.89,6.7A1.53,1.53,0,0,0,21.38,12h0a1.5,1.5,0,0,0,1.48-1.75,11,11,0,0,0-21.72,0A1.5,1.5,0,0,0,2.62,12h0a1.53,1.53,0,0,0,1.49-1.3A8,8,0,0,1,12,4Z" class="spinner"/>
            </svg>
<?php } else { ?>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="currentColor">
                <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
                <path fill="#2fb344" d="M17 3.34a10 10 0 1 1 -14.995 8.984l-.005 -.324l.005 -.324a10 10 0 0 1 14.995 -8.336zm-1.293 5.953a1 1 0 0 0 -1.32 -.083l-.094 .083l-3.293 3.292l-1.293 -1.292l-.094 -.083a1 1 0 0 0 -1.403 1.403l.083 .094l2 2l.094 .083a1 1 0 0 0 1.226 0l.094 -.083l4 -4l.083 -.094a1 1 0 0 0 -.083 -1.32z"/>
            </svg>
<?php } ?>
        </div>
        <h1><?php echo cbHtml($lang['rebuild'][$progress ? 'inProgress' : 'finished']); ?></h1>
    </div>
    <div class="text">
<?php if( $progress ) { ?>
        <p class="bold"><?php echo cbHtml($lang['rebuild']['warning']); ?></p>
        <p><?php echo cbHtml($lang['rebuild']['explain']); ?></p>
    </div>
    <div class="info">
        <p><b><?php echo round($progress['done'] / $progress['total'] * 100); ?> %</b> <?php echo cbHtml($lang['rebuild']['completed']); ?></p>
        <p><b><?php echo $progress['total'] - $progress['done']; ?></b> <?php echo cbHtml($lang['rebuild']['remaining']); ?></p>
<?php } else { ?>
        <p><?php echo cbHtml($lang['rebuild']['close']); ?></p>
<?php } ?>
    </div>
</div>
</body>
</html>
