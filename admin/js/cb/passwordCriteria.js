// Passwort-Kriterien beim Eintippen markieren (Profil und Seite zum Setzen eines neuen Passworts)
// Element: Liste aus cbPasswordCriteriaList(). options: { password, repeat } IDs der beiden Felder

// Passwort-Stärke wie cbPasswordStrength() in PHP berechnen (gleiche Punkte, damit die Anzeige zur
// Prüfung auf dem Server passt). PHP zählt Bytes, deshalb wird mit UTF-8-Bytes gerechnet.
function passwordStrength(password)
{
    var bytes = Array.from(new TextEncoder().encode(password));
    var str = bytes.map(function(b) { return String.fromCharCode(b); }).join('');
    var nLength = bytes.length;
    var nScore = nLength * 4;
    var arr = str.replace(/[ \t\n\x0B\f\r]+/g, '').split('');
    var len = arr.length;
    var n = { alphaUC: 0, alphaLC: 0, number: 0, symbol: 0, midChar: 0, consecUC: 0, consecLC: 0, consecNumber: 0, repChar: 0, repInc: 0, unqChar: 0, seqAlpha: 0, seqNumber: 0, seqSymbol: 0 };
    var tmp = { uc: null, lc: null, number: null };

    for( var i = 0; i < len; i++ )
    {
        var c = arr[i];

        if( /[A-Z]/.test(c) ) {
            if( tmp.uc !== null && tmp.uc + 1 === i ) { n.consecUC++; }
            tmp.uc = i; n.alphaUC++;
        } else if( /[a-z]/.test(c) ) {
            if( tmp.lc !== null && tmp.lc + 1 === i ) { n.consecLC++; }
            tmp.lc = i; n.alphaLC++;
        } else if( /[0-9]/.test(c) ) {
            if( i > 0 && i < len - 1 ) { n.midChar++; }
            if( tmp.number !== null && tmp.number + 1 === i ) { n.consecNumber++; }
            tmp.number = i; n.number++;
        } else {
            if( i > 0 && i < len - 1 ) { n.midChar++; }
            n.symbol++;
        }

        // Wiederholte Zeichen
        var exists = false;
        for( var b = 0; b < len; b++ ) {
            if( arr[i] === arr[b] && i !== b ) {
                exists = true;
                n.repInc += Math.abs(len / (b - i));
            }
        }
        if( exists ) {
            n.repChar++;
            n.unqChar = len - n.repChar;
            n.repInc = n.unqChar ? Math.ceil(n.repInc / n.unqChar) : Math.ceil(n.repInc);
        }
    }

    // Zeichenfolgen (wie im PHP-Original)
    var lower = str.replace(/[A-Z]/g, function(c) { return c.toLowerCase(); });
    var seq = function(chars, count) {
        var found = 0;
        for( var s = 0; s < count; s++ ) {
            var fwd = chars.substr(s, 3);
            var rev = fwd.split('').reverse().join('');
            if( fwd.indexOf(lower) !== -1 || rev.indexOf(lower) !== -1 ) { found++; }
        }
        return found;
    };
    n.seqAlpha = seq('abcdefghijklmnopqrstuvwxyz', 23);
    n.seqNumber = seq('01234567890', 8);
    n.seqSymbol = seq(')!@#$%^&*()', 8);

    // Punkte
    if( n.alphaUC > 0 && n.alphaUC < nLength ) { nScore += (nLength - n.alphaUC) * 2; }
    if( n.alphaLC > 0 && n.alphaLC < nLength ) { nScore += (nLength - n.alphaLC) * 2; }
    if( n.number > 0 && n.number < nLength ) { nScore += n.number * 4; }
    if( n.symbol > 0 ) { nScore += n.symbol * 6; }
    if( n.midChar > 0 ) { nScore += n.midChar * 2; }

    // Abzüge
    if( ( n.alphaLC > 0 || n.alphaUC > 0 ) && n.symbol === 0 && n.number === 0 ) { nScore -= nLength; }
    if( n.alphaLC === 0 && n.alphaUC === 0 && n.symbol === 0 && n.number > 0 ) { nScore -= nLength; }
    if( n.repChar > 0 ) { nScore -= n.repInc; }
    nScore -= n.consecUC * 2 + n.consecLC * 2 + n.consecNumber * 2;
    nScore -= n.seqAlpha * 3 + n.seqNumber * 3 + n.seqSymbol * 3;

    // Erfüllte Anforderungen
    var req = [nLength, n.alphaUC, n.alphaLC, n.number, n.symbol].filter(function(v) { return v >= 1; }).length;
    if( req > ( nLength >= 8 ? 3 : 4 ) ) { nScore += req * 2; }

    return Math.max(0, Math.min(100, nScore));
}

// Gleiche Regeln wie cbPasswordRules() in PHP
export default function(element, { password, repeat })
{
    const fields = [password, repeat].map(id => document.getElementById(id));

    function check()
    {
        const [value, repeated] = fields.map(field => field.value);
        const rules = {
            length: Array.from(value).length >= 8,
            uppercase: /[A-Z]/.test(value),
            lowercase: /[a-z]/.test(value),
            number: /[0-9]/.test(value),
            symbol: /[^a-zA-Z0-9]/.test(value),
            strength: value !== '' && passwordStrength(value) >= 75,
            match: value !== '' && value === repeated
        };

        for( const [rule, ok] of Object.entries(rules) ) {
            element.querySelector(`[data-rule="${rule}"]`).classList.toggle('ok', ok);
        }
    }

    fields.forEach(field => field.addEventListener('input', check));
    check();
}
