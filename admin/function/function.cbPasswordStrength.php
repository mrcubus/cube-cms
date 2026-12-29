<?php

/* Prüft die Stärke eines Passworts */

// Nach "The Password Meter" (http://www.passwordmeter.com/), Copyright (C) 2007 Jeff Todnem, Lizenz: GPL 2 oder später
// (licenses/GPL-3.0.txt). Von JavaScript nach PHP übertragen und angepasst.

function cbpasswordStrength( $password )
{
    $check = [
        'nScore' => 0, 'nLength' => 0, 'nAlphaUC' => 0, 'nAlphaLC' => 0, 'nNumber' => 0,
        'nSymbol' => 0, 'nMidChar' => 0, 'nRequirements' => 0, 'nAlphasOnly' => 0,
        'nNumbersOnly' => 0, 'nUnqChar' => 0, 'nRepChar' => 0, 'nRepInc' => 0,
        'nConsecAlphaUC' => 0, 'nConsecAlphaLC' => 0, 'nConsecNumber' => 0, 'nConsecSymbol' => 0,
        'nConsecCharType' => 0, 'nSeqAlpha' => 0, 'nSeqNumber' => 0, 'nSeqSymbol' => 0,
        'nSeqChar' => 0, 'nReqChar' => 0, 'nMultConsecCharType' => 0, 'nMultRepChar' => 1,
        'nMultConsecSymbol' => 1, 'nMultMidChar' => 2, 'nMultRequirements' => 2,
        'nMultConsecAlphaUC' => 2, 'nMultConsecAlphaLC' => 2, 'nMultConsecNumber' => 2,
        'nReqCharType' => 3, 'nMultAlphaUC' => 3, 'nMultAlphaLC' => 3, 'nMultSeqAlpha' => 3,
        'nMultSeqNumber' => 3, 'nMultSeqSymbol' => 3, 'nMultLength' => 4, 'nMultNumber' => 4,
        'nMultSymbol' => 6, 'nTmpAlphaUC' => '', 'nTmpAlphaLC' => '', 'nTmpNumber' => '',
        'nTmpSymbol' => "",
        'sAlphas' => "abcdefghijklmnopqrstuvwxyz",
        'sNumerics' => "01234567890",
        'sSymbols' => ")!@#$%^&*()",
        'nMinPwdLen' => 8
    ];

    // Passwort-Länge
    $check['nLength'] = strlen( $password );

    // Passwort-Score
    $check['nScore']  = ( $check['nLength'] * $check['nMultLength'] );

    // Doppelte Leerzeichen entfernen
    $arrPwd = preg_replace( "/\s+/", "", $password );

    // Passwort in einzelne Zeichen aufsplitten
    $arrPwd = str_split($arrPwd);

    // Länge des (bereinigten) Passworts
    $arrPwdLen = count($arrPwd);

    // Bereinigtes Passwort durchlaufen und auf Groß-, Kleinbuchstaben, Zahlen und Sonderzeichen prüfen
    for( $i=0; $i < $arrPwdLen; $i++ )
    {
        // Großbuchstaben zählen
        if( preg_match_all( "/[A-Z]/", $arrPwd[$i] ) )
        {
            if( $check['nTmpAlphaUC'] != '' && ( $check['nTmpAlphaUC'] + 1 ) == $i )
            {
                $check['nConsecAlphaUC']++;
                $check['nConsecCharType']++;
            }
            $check['nTmpAlphaUC'] = $i;
            $check['nAlphaUC']++;
        }

        // Kleinbuchstaben zählen
        elseif( preg_match_all( "/[a-z]/", $arrPwd[$i] ) )
        {
            if( $check['nTmpAlphaLC'] != '' && ( $check['nTmpAlphaLC'] + 1 ) == $i )
            {
                $check['nConsecAlphaLC']++;
                $check['nConsecCharType']++;
            }
            $check['nTmpAlphaLC'] = $i;
            $check['nAlphaLC']++;
        }

        // Zahlen zählen
        elseif( preg_match_all( "/[0-9]/", $arrPwd[$i] ) )
        {
            if( $i > 0 && $i < ( $arrPwdLen - 1) ) {
                $check['nMidChar']++;
            }

            if( $check['nTmpNumber'] != '' && ( $check['nTmpNumber'] + 1 ) == $i )
            {
                $check['nConsecNumber']++;
                $check['nConsecCharType']++;
            }
            $check['nTmpNumber'] = $i;
            $check['nNumber']++;
        }

        // Sonderzeichen zählen
        elseif( preg_match_all( "/[^a-zA-Z0-9]+/", $arrPwd[$i] ) )
        {
            if( $i > 0 && $i < ( $arrPwdLen - 1 ) ) {
                $check['nMidChar']++;
            }

            if( $check['nTmpSymbol'] != '' && ( $check['nTmpSymbol'] + 1 ) == $i )
            {
                $check['nConsecSymbol']++;
                $check['nConsecCharType']++;
            }
            $check['nTmpSymbol'] = $i;
            $check['nSymbol']++;
        }

        // Passwort nach wiederkehrendne Zeichen untersuchen
        $bCharExists = false;
        for( $b = 0; $b < $arrPwdLen; $b++ )
        {
            if( $arrPwd[$i] == $arrPwd[$b] && $i != $b )
            {
                $bCharExists = true;

                # Calculate increment deduction based on proximity to identical characters
                # Deduction is incremented each time a new match is discovered
                # Deduction amount is based on total password length divided by the
                # difference of distance between currently selected match
                $check['nRepInc'] += abs($arrPwdLen/($b-$i));
            }
        }

        if( $bCharExists )
        {
            $check['nRepChar']++;
            $check['nUnqChar'] = $arrPwdLen-$check['nRepChar'];
            $check['nRepInc'] = $check['nUnqChar'] ? ceil( $check['nRepInc']/$check['nUnqChar'] ) : ceil( $check['nRepInc'] );
        }
    }

    /* Check for sequential alpha string patterns (forward and reverse) */
    for( $s=0; $s < 23; $s++) {
        $sFwd = substr( $check['sAlphas'], $s, 3 );
        $sRev = strrev( $sFwd );
        if( strpos( $sFwd, strtolower( $password ) ) !== false || strpos( $sRev, strtolower( $password ) ) !== false ) {
            $check['nSeqAlpha']++;
            $check['nSeqChar']++;
        }
    }

    /* Check for sequential numeric string patterns (forward and reverse) */
    for( $s=0; $s < 8; $s++) {
        $sFwd = substr( $check['sNumerics'], $s, 3 );
        $sRev = strrev( $sFwd );
        if( strpos( $sFwd, strtolower( $password ) ) !== false || strpos( $sRev, strtolower( $password ) ) !== false ) {
            $check['nSeqNumber']++;
            $check['nSeqChar']++;
        }
    }

    /* Check for sequential symbol string patterns (forward and reverse) */
    for( $s=0; $s < 8; $s++) {
        $sFwd = substr( $check['sSymbols'], $s, 3 );
        $sRev = strrev( $sFwd );
        if( strpos( $sFwd, strtolower( $password ) ) !== false || strpos( $sRev, strtolower( $password ) ) !== false ) {
            $check['nSeqSymbol']++;
            $check['nSeqChar']++;
        }
    }

    /* General point assignment */
    if( $check['nAlphaUC'] > 0 && $check['nAlphaUC'] < $check['nLength'] ) {
        $check['nScore'] = ($check['nScore'] + (($check['nLength'] - $check['nAlphaUC']) * 2));
    }

    if( $check['nAlphaLC'] > 0 && $check['nAlphaLC'] < $check['nLength'] ) {
        $check['nScore'] = ($check['nScore'] + (($check['nLength'] - $check['nAlphaLC']) * 2));
    }

    if( $check['nNumber'] > 0 && $check['nNumber'] < $check['nLength'] ) {
        $check['nScore'] = ($check['nScore'] + ($check['nNumber'] * $check['nMultNumber']));
    }

    if( $check['nSymbol'] > 0 ) {
        $check['nScore'] = ($check['nScore'] + ($check['nSymbol'] * $check['nMultSymbol']));
    }

    if( $check['nMidChar'] > 0 ) {
        $check['nScore'] = ($check['nScore'] + ($check['nMidChar'] * $check['nMultMidChar']));
    }

    // Point deductions for poor practices

    // Only Letters
    if( ( $check['nAlphaLC'] > 0 || $check['nAlphaUC'] > 0 ) && $check['nSymbol'] === 0 && $check['nNumber'] === 0 ) {
        $check['nScore'] = ($check['nScore'] - $check['nLength']);
        $check['nAlphasOnly'] = $check['nLength'];
    }

    // Only Numbers
    if( $check['nAlphaLC'] === 0 && $check['nAlphaUC'] === 0 && $check['nSymbol'] === 0 && $check['nNumber'] > 0 ) {
        $check['nScore'] = ($check['nScore'] - $check['nLength']);
        $check['nNumbersOnly'] = $check['nLength'];
    }

    // Same character exists more than once
    if( $check['nRepChar'] > 0 ) {
        $check['nScore'] = ($check['nScore'] - $check['nRepInc']);
    }

    // Consecutive Uppercase Letters exist
    if( $check['nConsecAlphaUC'] > 0 ) {
        $check['nScore'] = ($check['nScore'] - ($check['nConsecAlphaUC'] * $check['nMultConsecAlphaUC']));
    }

    // Consecutive Lowercase Letters exist
    if( $check['nConsecAlphaLC'] > 0 ) {
        $check['nScore'] = ($check['nScore'] - ($check['nConsecAlphaLC'] * $check['nMultConsecAlphaLC']));
    }

    // Consecutive Numbers exist
    if( $check['nConsecNumber'] > 0 ) {
        $check['nScore'] = ($check['nScore'] - ($check['nConsecNumber'] * $check['nMultConsecNumber']));
    }

    // Sequential alpha strings exist (3 characters or more)
    if ($check['nSeqAlpha'] > 0 ) {
        $check['nScore'] = ($check['nScore'] - ($check['nSeqAlpha'] * $check['nMultSeqAlpha']));
    }

    // Sequential numeric strings exist (3 characters or more)
    if ($check['nSeqNumber'] > 0 ) {
        $check['nScore'] = ($check['nScore'] - ($check['nSeqNumber'] * $check['nMultSeqNumber']));
    }

    // Sequential symbol strings exist (3 characters or more)
    if ($check['nSeqSymbol'] > 0) {
        $check['nScore'] = ($check['nScore'] - ($check['nSeqSymbol'] * $check['nMultSeqSymbol']));
    }

    // Prüfen, ob notwendige Anforderungen erfüllt sind
    $arrChars = array( $check['nLength'], $check['nAlphaUC'], $check['nAlphaLC'], $check['nNumber'], $check['nSymbol'] );
    $arrCharsLen = count( $arrChars );

    for( $c = 0; $c < $arrCharsLen; $c++ )
    {
        if( $arrChars[$c] >= 1 ) {
            $check['nReqChar']++;
        }
    }

    $check['nRequirements'] = $check['nReqChar'];
    if( strlen( $password ) >= $check['nMinPwdLen']) {
        $check['nMinReqChars'] = 3;
    } else {
        $check['nMinReqChars'] = 4;
    }

    // One or more required characters exist
    if( $check['nRequirements'] > $check['nMinReqChars'] ) {
        $check['nScore'] = ($check['nScore'] + ($check['nRequirements'] * 2));
    }

    /* Determine complexity based on overall score */
    if( $check['nScore'] > 100) {
        $check['nScore'] = 100;
    } elseif( $check['nScore'] < 0 ) {
        $check['nScore'] = 0;
    }

    return $check['nScore'];
}

?>