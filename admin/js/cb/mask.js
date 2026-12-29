// Eingabemaske (IMask): zeigt die Eingabe gegliedert an, abgeschickt wird der reine Wert
// options: { pattern, radix, separator } radix und separator nur bei Kommazahlen

export default function(input, { pattern, radix, separator })
{
    const mask = IMask(input, radix ? {
        mask: Number,
        lazy: false,
        radix,
        thousandsSeparator: separator,

        // Nachkommastellen wie im Muster
        scale: pattern.split(radix)[1]?.length ?? 2,
        padFractionalZeros: false,
        normalizeZeros: true,

        // Das andere Zeichen gilt beim Tippen auch als Komma
        mapToRadix: [radix === ',' ? '.' : ',']
    } : {
        mask: pattern,
        lazy: false
    });

    // Der Name wandert zu einem versteckten Feld mit dem Wert ohne Gliederung, bei Zahlen z.B. "1234.56"
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = input.name;
    input.removeAttribute('name');
    input.after(hidden);

    const update = () => { hidden.value = mask.unmaskedValue; };
    mask.on('accept', update);
    update();
}
