// QR-Code für die Zwei-Faktor-Anmeldung zeichnen. Braucht js/qrcode/qrcode.js.
// options: { uri }

export default function(element, { uri })
{
    const code = qrcode(0, 'M');
    code.addData(uri);
    code.make();
    element.innerHTML = code.createSvgTag({ cellSize: 4, margin: 16, scalable: true });
}
