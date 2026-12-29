<?php

/* String als gültige E-Mail-Adresse validieren */

// Geprüft wird genau die übergebene Adresse (keine Bereinigung vorab), denn gespeichert wird auch genau diese.
//
// - Lokaler Teil (vor dem @): nur ASCII, wie FILTER_VALIDATE_EMAIL ihn erlaubt. Umlaute dort (müller@…) setzen
//   SMTPUTF8 beim empfangenden Server voraus und werden abgelehnt.
// - Domain (nach dem @): Umlaut-Domains (info@müller.de) werden per idn_to_ascii() in Punycode umgewandelt.
//   Ohne PHP-Erweiterung intl ist das nicht möglich, solche Domains werden dann abgelehnt.
// - Die Domain muss per DNS erreichbar sein: MX-Eintrag oder – als Rückfall laut RFC 5321 – A-/AAAA-Eintrag.
//   Ist kein DNS verfügbar, wird jede Adresse abgelehnt.
function cbValidateEmail(
    string $email   # Zu prüfende E-Mail-Adresse
): bool
{
    // Domain abtrennen (am letzten @; mehrere @ lehnt FILTER_VALIDATE_EMAIL unten ab)
    $at = strrpos($email, '@');
    if( $at === false || $at === 0 || $at === strlen($email) - 1 ) {
        return false;
    }

    $local = substr($email, 0, $at);
    $domain = substr($email, $at + 1);

    // Umlaut-Domain in Punycode umwandeln (müller.de -> xn--mller-kva.de)
    if( preg_match('/[^\x00-\x7F]/', $domain) )
    {
        if( !function_exists('idn_to_ascii') ) {
            return false;
        }

        $domain = idn_to_ascii($domain, IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46);
        if( $domain === false ) {
            return false;
        }
    }

    // Aufbau prüfen (lehnt u. a. Leerzeichen, Umlaute im lokalen Teil und mehrere @ ab)
    if( filter_var($local . '@' . $domain, FILTER_VALIDATE_EMAIL) === false ) {
        return false;
    }

    // Domain muss Mails annehmen können. Der Punkt am Ende verhindert, dass der Resolver eine lokale
    // Such-Domain anhängt (z. B. "firma" -> "firma.intern").
    $fqdn = rtrim($domain, '.') . '.';

    return checkdnsrr($fqdn, 'MX') || checkdnsrr($fqdn, 'A') || checkdnsrr($fqdn, 'AAAA');
}

?>
