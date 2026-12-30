<?php

/* Button erzeugen */

function cbButtons(
    array $buttons  # Buttons: je Eintrag name, url (null = Knopf, den ein Skript bedient) und optional class, color, ghost, icon, dataSubmit, dataModal, dataSource, target,
                    # leave (verlässt eine Maske: bei ungespeicherten Änderungen erst nach Rückfrage)
                    # unsaved (Maske enthält von Anfang an ungespeicherte Änderungen, z. B. eine geladene Version)
): void
{
    // Nur ausgeben, wenn Buttons vorhanden
    foreach( $buttons as $button )
    {
        // Was keine Adresse hat, ist kein Link
        $isLink = isset($button['url']);

        echo '                    '. ( $isLink ? '<a href="'. $button['url'] .'"' : '<button type="button"' ) .' class="btn';

        if( !empty($button['class']) ) {
            echo ' '. $button['class'];
        }

        if( !empty($button['color']) ) {
            echo ' btn-'. $button['color'];
        }

        if( isset($button['ghost']) && $button['ghost'] === TRUE ) {
            echo ' btn-ghost';
        }

        if( !empty($button['icon']) ) {
            echo ' btn-icon';
        }

        if( !empty($button['dataSubmit']) ) {
            echo '" data-submit="'. $button['dataSubmit'];
        }

        if( !empty($button['dataModal']) ) {
            echo '" data-modal="'. $button['dataModal'];
        }

        if( !empty($button['dataSource']) ) {
            echo '" data-source="'. $button['dataSource'];
        }

        // 1 = fehlgeschlagenes Speichern, die Eingaben stehen nur noch im Formular (siehe js/page/leave.js)
        if( !empty($button['leave']) ) {
            echo '" data-leave="'. ( isset($_POST['submitForm']) || !empty($button['unsaved']) ? '1' : '0' );
        }

        if( !empty($button['target']) ) {
            echo '" target="'. $button['target'];
        }

        echo '">';

        if( !empty($button['icon']) ) {
            echo $button['icon'];
        }

        echo cbHtml($button['name']) .( $isLink ? '</a>' : '</button>' ) ."\n";
    }

    return;
}

?>