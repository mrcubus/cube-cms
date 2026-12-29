<?php

/* Wurde in einem (verschachtelten) $_FILES-Array eine Datei hochgeladen? */

function cbFilesUploaded(
    mixed $filesArray  # $_FILES['content'] oder Teil davon
): bool
{
    if( !is_array($filesArray) || !isset($filesArray['error']) ) {
        return false;
    }

    // Einzelne Datei (kein verschachteltes Array)
    if( !is_array($filesArray['error']) ) {
        return ( (int)$filesArray['error'] === UPLOAD_ERR_OK );
    }

    $found = false;

    array_walk_recursive( $filesArray['error'], function( $error ) use ( &$found ) {
        if( (int)$error === UPLOAD_ERR_OK ) {
            $found = true;
        }
    });

    return $found;
}

?>
