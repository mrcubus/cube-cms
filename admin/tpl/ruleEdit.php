<div class="body">
<?php

// Hauptnavigation
cbNavMain(
    $lang,        # Sprachdatei
    $permission,  # Zugriffsrechte
    $navMain      # Navigationspunkte
);

// Subnavigation
cbNavSub( $zone, $navSub['headline'], $navSub['items'], null, null);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col flex-row">
                    <h1><?php echo cbHtml($h1); ?></h1>
<?php

// Sichtbarkeit
// Sichtbarkeit
echo '                <span class="badge badge-'. ( $form->status == 'active' ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$form->status]) ."</span>\n";

?>
            </div>
<?php

if( !empty($buttons) )
{
    echo '            <div class="col">
                <div class="buttons">'."\n";

    if( !empty($buttons) )
    {
        echo cbButtons($buttons);

        if( isset($script) ) {
            echo $script;
        }
    }

    echo "                </div>
            </div>\n";

}

?>
            </div>
        </div>
<?php if( isset($errors) && !empty($errors) ) { ?>
        <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '            <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. cbHtml($error) ."</span></li>\n";
}
unset($error);

?>
        </ul>
<?php } ?>
        <div class="page-body">
<?php if( $usable ) { ?>
            <form action="<?php echo $formUrl; ?>" accept-charset="utf-8" class="row" enctype="multipart/form-data" id="formSubmit" method="post">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="rule" data-tab="5"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="rule" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['availability']); ?></span></button></li>
<?php if( count($form->folders) > 1 ) { ?>
                                <li><button type="button" data-area="rule" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['ruleContainer']); ?></span></button></li>
<?php } ?>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-5<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_name" name="rule[name]" type="text" value="<?php echo cbHtml($form->name); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_function"><?php echo cbHtml($lang['label']['function']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="rule[function]" id="_function" value="<?php echo cbHtml($form->function); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" id="_comment" name="rule[comment]" rows="4" cols="50"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_status"><?php echo cbHtml($lang['label']['status'] ); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_status" name="rule[status]">
                                            <option value="active"<?php if( $form->status == 'active' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['active']); ?></option>
                                            <option value="inactive"<?php if( $form->status == 'inactive' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['inactive']); ?></option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
<?php

if( $form->containers )
{
    echo '                                <div class="card-fieldset">
                                    <div class="card-rights">
                                        <table>
                                            <tr>
                                                <th class="first"></th>
                                                <th></th>
                                                <th class="last"><label for="ruleAvailable">'. cbHtml($lang['label']['ruleAvailable']) .'</label><input class="_column" id="ruleAvailable" type="checkbox" hidden></th>
                                            </tr>'."\n";

    foreach( $form->containers as $key => $value )
    {
        echo '                                            <tr>
                                                <td';

        if( isset($value['depth']) && $value['depth'] > 0 ) {
            echo ' class="parent" style="padding-left: '. ( 10+$value['depth']*30 ) .'px"';
        }

        echo '>';

        if( isset($value['depth']) && $value['depth'] > 0 ) {
            echo '<span class="root" style="left: '. ( ($value['depth']*30)-15 ) .'px"></span>';
        }

        echo cbHtml($value['title']) .'</td>
                                                <td><span class="badge badge-'. ( $value['type'] == 'content' ? 'blue' : 'violet' ) .'">'. cbHtml($lang['rule']['type'][$value['type']]) .'</span></td>
                                                <td><input class="form-checkbox" aria-label="'. cbHtml($value['title'] .': '. $lang['label']['ruleAvailable']) .'" data-column="ruleAvailable" type="checkbox" name="rule[available][]" id="_available-'. $key .'" value="'. $key .'"';
        if( in_array($key, $form->available, true) ) { echo ' checked'; }
        echo '></td>
                                            </tr>'."\n";
    }

    unset($key);
    unset($value);

    echo "                                        </table>
                                    </div>
                                </div>\n";
}
else
{
    echo cbHtml($lang['rule']['noContentContainer']);
}

?>
                            </div>
<?php if( count($form->folders) > 1 ) { ?>
                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_container"><?php echo cbHtml($lang['label']['ruleContainer']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_container" name="rule[container]">
<?php

foreach( $form->folders as $key => $value )
{
    echo '                                            <option value="'. $key .'"'. ( $key == $form->folderId ? ' selected' : '' ) .'>';

    for( $i=0; $i < $value['depth']; $i++) {
        echo " &nbsp; &nbsp;";
    }

    if( $value['depth'] > 0 ) {
        echo ' &rdca; ';
    }

    echo cbHtml($value['title']) ."</option>\n";
}

unset($key);
unset($value);

?>
                                        </select>
                                    </div>
                                </div>
                            </div>
<?php } ?>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $rule ) { ?>
                    <input type="hidden" name="id" value="<?php echo $rule->id; ?>">
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('edit', $rule->id); ?>">
<?php } else { ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token('new', $folder->id); ?>">
<?php } ?>
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
<?php } ?>
        </div>
    </div>
</div>
