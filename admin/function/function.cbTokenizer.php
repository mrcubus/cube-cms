<?php

include_once(__DIR__ .'/function.cbBuildQuery.php');
include_once(__DIR__ .'/function.cbTokenizerLinks.php');

/* Code einfärben und eingebettete Templates verlinken */

// Alle Ausgaben vergleicht _dev/tests/tokenizer.php mit tokenizer.txt.

// Farbe (CSS-Klasse) => Bestandteile des Codes. Alles, was hier fehlt, bleibt ohne Farbe
const CB_TOKENIZER_COLORS = [
    'white' => [
        T_ATTRIBUTE, T_CLOSE_TAG, T_DOUBLE_COLON, T_ELLIPSIS, T_END_HEREDOC, T_FN, T_NS_C, T_NS_SEPARATOR, T_NUM_STRING,
        T_OPEN_TAG, T_OPEN_TAG_WITH_ECHO, T_START_HEREDOC, T_STRING_VARNAME
    ],
    'blue' => [
        T_ECHO, T_EMPTY, T_EVAL, T_EXIT, T_INCLUDE, T_INCLUDE_ONCE, T_ISSET, T_LIST, T_PRINT, T_REQUIRE, T_REQUIRE_ONCE,
        T_RETURN, T_UNSET
    ],
    'violet' => [
        T_ABSTRACT, T_ARRAY, T_ARRAY_CAST, T_AS, T_BOOL_CAST, T_BREAK, T_CALLABLE, T_CASE, T_CATCH, T_CLASS, T_CLASS_C,
        T_CLONE, T_CONST, T_CONTINUE, T_DECLARE, T_DEFAULT, T_DO, T_DOUBLE_CAST, T_ELSE, T_ELSEIF, T_ENDDECLARE, T_ENDFOR,
        T_ENDFOREACH, T_ENDIF, T_ENDSWITCH, T_ENDWHILE, T_ENUM, T_EXTENDS, T_FINAL, T_FINALLY, T_FOR, T_FOREACH, T_FUNCTION,
        T_GLOBAL, T_GOTO, T_IF, T_IMPLEMENTS, T_INSTANCEOF, T_INSTEADOF, T_INT_CAST, T_INTERFACE, T_LOGICAL_AND,
        T_LOGICAL_OR, T_LOGICAL_XOR, T_MATCH, T_NAMESPACE, T_NEW, T_OBJECT_CAST, T_PRIVATE, T_PROTECTED, T_PUBLIC,
        T_READONLY, T_STATIC, T_STRING_CAST, T_SWITCH, T_THROW, T_TRAIT, T_TRY, T_UNSET_CAST, T_USE, T_VAR, T_WHILE, T_YIELD,
        T_YIELD_FROM
    ],
    'hellgruen' => [
        T_CONSTANT_ENCAPSED_STRING, T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML
    ],
    'aqua' => [
        T_AND_EQUAL, T_BOOLEAN_AND, T_BOOLEAN_OR, T_COALESCE, T_COALESCE_EQUAL, T_CONCAT_EQUAL, T_DEC, T_DIV_EQUAL,
        T_DOUBLE_ARROW, T_INC, T_IS_EQUAL, T_IS_GREATER_OR_EQUAL, T_IS_IDENTICAL, T_IS_NOT_EQUAL, T_IS_NOT_IDENTICAL,
        T_IS_SMALLER_OR_EQUAL, T_MINUS_EQUAL, T_MOD_EQUAL, T_MUL_EQUAL, T_NULLSAFE_OBJECT_OPERATOR, T_OBJECT_OPERATOR,
        T_OR_EQUAL, T_PLUS_EQUAL, T_POW, T_POW_EQUAL, T_SL, T_SL_EQUAL, T_SPACESHIP, T_SR, T_SR_EQUAL, T_XOR_EQUAL
    ],
    'orange' => [
        T_DIR, T_DNUMBER, T_FILE, T_FUNC_C, T_LINE, T_LNUMBER, T_METHOD_C, T_TRAIT_C
    ],
    'yellow' => [
        T_HALT_COMPILER, T_NAME_FULLY_QUALIFIED, T_NAME_QUALIFIED, T_NAME_RELATIVE, T_STRING
    ],
    'lachs' => [
        T_VARIABLE
    ],
    'dunkelblau' => [
        T_COMMENT, T_DOC_COMMENT
    ]
];

// Rückgabe: 'code' = HTML, 'linkedTemplates' = IDs der verlinkten Templates und Abfragen in der Reihenfolge des Codes
function cbTokenizer(
    PDO $pdo,           # DB-Verbindung
    array $permission,  # Zugriffsrechte
    string $code        # Code des Templates, der Regel oder des Feldes
): array
{
    // Unvollständiger Code ist erlaubt, PHP meldet dazu Warnungen
    $tokens = @token_get_all($code);
    $links = cbTokenizerLinks($pdo, $permission, $tokens);
    $ends = array_column($links, 'end');
    $html = '';

    foreach( $tokens as $index => $token )
    {
        if( isset($links[$index]) ) {
            $html .= '<a href="'. C_BACKEND_URL .'template/?'. cbBuildQuery(['id' => $links[$index]['id']]) .'">';
        }

        $html .= cbTokenizerColor($token);

        if( in_array($index, $ends, true) ) {
            $html .= '</a>';
        }
    }

    // Einrückungen und Umbrüche im HTML erhalten
    $html = str_replace(
        ["\n ", "\n", '  ', '&nbsp;  ', "\t"],
        ["\n&nbsp;", "<br>\n", '&nbsp; ', '&nbsp; &nbsp;', '&nbsp; '],
        $html
    );

    return ['code' => $html, 'linkedTemplates' => array_column($links, 'id')];
}

// Ein Bestandteil des Codes als HTML. Einzelne Zeichen wie „;“ liefert PHP als Text statt als Array
function cbTokenizerColor( array|string $token ): string
{
    static $colors = [];

    if( !$colors )
    {
        foreach( CB_TOKENIZER_COLORS as $color => $types ) {
            $colors += array_fill_keys($types, $color);
        }
    }

    [$type, $text] = is_array($token) ? $token : [null, $token];

    // Ungültige Zeichen ersetzen, sonst liefert htmlspecialchars() für den ganzen Bestandteil einen leeren Text
    $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return isset($colors[$type ?? '']) ? '<span class="'. $colors[$type] .'">'. $text .'</span>' : $text;
}

?>
