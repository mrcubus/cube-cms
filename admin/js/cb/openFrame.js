// Gleich nach dem Laden der Seite eine andere Seite in einem Fenster öffnen
// options: { url }

import { openFrame } from 'page/frame';

export default function(element, { url })
{
    openFrame(url, 800, 600);
}
