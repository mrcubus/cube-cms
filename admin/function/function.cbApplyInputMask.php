<?php

/* Input Mask anwenden */

function cbApplyInputMask(
    mixed $value,
    mixed $pattern
)
{
    $placeholders = ['0', 'a'];

    $result = '';
    $valueOffset = 0;
    $value = (string)$value;

    for( $i = 0; $i < strlen($pattern); $i++ )
    {
        $patternChar = $pattern[$i];

        if( in_array($patternChar, $placeholders) )
        {
            // Wenn im Pattern eine '0' oder ein 'a' steht, fülle sie mit dem nächsten Zeichen
            if( isset($value[$valueOffset]) ) {
                $result .= $value[$valueOffset];
                $valueOffset++;
            }
        } else {
            // Jedes andere Zeichen bleibt genau so stehen
            $result .= $patternChar;
        }
    }

    return $result;
}

?>