<?php

/* String als gültiges Datum vom Typ [date|datetime] validieren */

function cbValidateDate(
    $date,
    $type = 'date'
)
{
    // Mögliche Datumsangaben
    $array = ['d.m.Y H:i:s', 'd.m.Y H:i',   'd.n.Y H:i:s', 'd.n.Y H:i',   'j.m.Y H:i:s',
              'j.m.Y H:i',   'j.n.Y H:i:s', 'j.n.Y H:i',   'd.m.Y',       'd.n.Y',
              'j.m.Y',       'j.n.Y',       'd.m.y H:i:s', 'd.m.y H:i',   'd.n.y H:i:s',
              'd.n.y H:i',   'j.m.y H:i:s', 'j.m.y H:i',   'j.n.y H:i:s', 'j.n.y H:i',
              'd.m.y',       'd.n.y',       'j.m.y',       'j.n.y',       'Y-m-d H:i:s',
              'Y-m-d H:i',   'Y-n-d H:i:s', 'Y-n-d H:i',   'Y-m-j H:i:s', 'Y-m-j H:i',
              'Y-n-j H:i:s', 'Y-n-j H:i',   'Y-m-d',       'Y-n-d',       'Y-m-j',
              'Y-n-j',       'y-m-d H:i:s', 'y-m-d H:i',   'y-n-d H:i:s', 'y-n-d H:i',
              'y-m-j H:i:s', 'y-m-j H:i',   'y-n-j H:i:s', 'y-n-j H:i',   'y-m-d',
              'y-n-d',       'y-m-j',       'y-n-j'];

    // Alle Datumsangaben durchlaufen
    foreach( $array as $format )
    {
        // Prüfen, ob der Wert für die jeweilige Datumsangabe ein gültiges Datum ist.
        if( cbCheckDate( $date, $format ) )
        {
            // Typ: Datetime
            if( $type == 'datetime' )
            {
                // Bei Angaben ohne Uhrzeit wird diese automatisch auf 0:00 Uhr gesetzt
                if( in_array( $format, ['d.m.Y', 'd.n.Y', 'j.m.Y', 'j.n.Y', 'd.m.y', 'd.n.y', 'j.m.y', 'j.n.y', 'Y-m-d', 'Y-n-d', 'Y-m-j', 'Y-n-j', 'y-m-d', 'y-n-d', 'y-m-j', 'y-n-j'] ) ) {
                    $status = DateTime::createFromFormat($format, $date)->format('Y-m-d') .' 00:00:00';
                } else {
                    $status = DateTime::createFromFormat($format, $date)->format('Y-m-d H:i:s');
                }
            }

            // Typ: Date
            else {
                $status = DateTime::createFromFormat($format, $date)->format('Y-m-d');
            }
        }
    }

    unset($format);

    // "status" ist nur gefüllt, wenn es sich um ein korrektes Datum handelt.
    if( !isset($status ) ) {
        return FALSE;
    } else {
        return $status;
    }
}



/* Datum erzeugen */

function cbCheckDate($date, $format = 'Y-m-d H:i:s')
{
    $d = DateTime::createFromFormat( $format, $date );
    return $d && $d->format($format) == $date;
}

?>