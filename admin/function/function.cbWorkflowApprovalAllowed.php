<?php

/* Darf ein Übergang „mit Freigabe“ eingestellt werden? */

// Nicht bei Übergängen nach „Privat“: Ein privater Beitrag ist nur für den Ersteller sichtbar, es gibt nichts
// zu prüfen. Bis zur Freigabe läge ein neuer Beitrag außerdem als Entwurf vor und wäre damit für andere sichtbar.
function cbWorkflowApprovalAllowed(
    ?string $to
): bool
{
    return ( $to !== 'private' );
}

?>
