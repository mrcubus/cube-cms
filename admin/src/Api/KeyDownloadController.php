<?php

namespace Cube\Api;

use Cube\Http\Request;
use Cube\Http\Response;

/* Private Key eines neuen API-Zugangs herunterladen */

// Das geht genau einmal: PendingKey::take() löscht ihn sofort, auch wenn der Download danach abbricht.
final class KeyDownloadController
{
    public function handle(
        Request $request
    ): Response
    {
        $key = PendingKey::take();

        // Schon abgeholt, abgelaufen oder nie einer angelegt
        if( $key === null ) {
            return Response::redirect(C_BACKEND_URL .'apis/');
        }

        return Response::download(
            'private_key_api'. $key['apiId'] .'.pem',
            'application/x-pem-file',
            function() use ( $key ): void {
                echo $key['pem'];
            },
            strlen($key['pem'])
        );
    }
}
