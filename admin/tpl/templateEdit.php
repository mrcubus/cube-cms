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
                <div class="col">
                    <h1><?php echo cbHtml($h1); ?></h1>
                    <span class="badge badge-green badge-code"><?php echo cbHtml($lang['template']['type']['code']); ?></span>
                </div>
<?php

if( !empty($buttons) )
{
    echo '            <div class="col">
                <div class="buttons">'."\n";

    echo cbButtons($buttons) . $script;

    echo "                </div>
            </div>\n";

}

?>
        </div>
        </div>
<?php if( !empty($errors) ) { ?>
        <ul class="page-error">
<?php

foreach( $errors as $error ) {
    echo '            <li><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M12 9v4"/><path d="M10.363 3.591l-8.106 13.534a1.914 1.914 0 0 0 1.636 2.871h16.214a1.914 1.914 0 0 0 1.636 -2.87l-8.106 -13.536a1.914 1.914 0 0 0 -3.274 0z"/><path d="M12 16h.01"/></svg><span>'. ( is_array($error) ? $error['html'] : cbHtml($error) ) ."</span></li>\n";
}

?>
        </ul>
<?php } ?>
        <div class="page-body">
<?php if( $usable ) { ?>
            <form action="<?php echo $formUrl; ?>" accept-charset="utf-8" class="row" enctype="multipart/form-data" id="formSubmit" method="post">
<?php } else { ?>
            <div class="row">
<?php } ?>
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="template" data-tab="1"<?php if( !isset($_SESSION[$zone]['tab']) || !in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['code'] ); ?></span></button></li>
                                <li><button type="button" data-area="template" data-tab="2"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 2 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['availability']); ?></span></button></li>
<?php if( count($form->folders) > 1 ) { ?>
                                <li><button type="button" data-area="template" data-tab="3"<?php if( isset($_SESSION[$zone]['tab']) && $_SESSION[$zone]['tab'] == 3 ) { echo ' class="a"'; } ?>><span><?php echo cbHtml($lang['tab']['templateContainer']); ?></span></button></li>
<?php } ?>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php if( isset($_SESSION[$zone]['tab']) && in_array( $_SESSION[$zone]['tab'], [2, 3] ) ) { echo ' x'; } ?>">
                                <div class="card-field">
                                    <div class="card-label"><?php echo cbHtml($lang['label']['code']); ?></div>
                                    <div class="card-content">
                                        <div class="card-code-editor"<?php echo cbPart('codeEditor'); ?>>
                                            <div class="card-code-edit" id="editor"></div>
                                            <textarea name="template[code]" id="_code" class="x" rows="25" cols="50"><?php echo cbHtml($form->code); ?></textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 2 ) { echo ' x'; } ?>">
<?php

if( $form->containers )
{
    echo '                                <div class="card-rights">
                                    <table>
                                        <tr>
                                            <th class="first"></th>
                                            <th></th>
                                            <th><label for="templateAvailable">'. cbHtml($lang['label']['templateAvailable']) .'</label><input class="_column" id="templateAvailable" type="checkbox" hidden></th>
                                            <th><label for="templateSelectable">'. cbHtml($lang['label']['templateSelectable']) .'</label><input class="_column" id="templateSelectable" type="checkbox" hidden></th>
                                            <th class="last"><label for="templateDefault">'. cbHtml($lang['label']['templateDefault']) .'</label><input class="_column" id="templateDefault" type="checkbox" hidden></th>
                                        </tr>'."\n";

    foreach( $form->containers as $key => $value )
    {
        echo '                                        <tr class="_template'. $key .'">
                                            <td';

        if( isset($value['depth']) && $value['depth'] > 0 ) {
            echo ' class="parent" style="padding-left: '. ( $value['depth'] * 30 + 10 ) .'px"';
        }

        echo '>';

        if( isset($value['depth']) && $value['depth'] > 0 ) {
            echo '<span class="root" style="left: '. ( $value['depth'] * 30 - 15 ) .'px"></span>';
        }

        echo '<label for="_template'. $key .'">'. cbHtml($value['title']) .'</label><input type="checkbox" class="_row" id="_template'. $key .'" hidden></td>
                                                <td><span class="badge badge-'. ( $value['type'] == 'content' ? 'blue' : 'violet' ) .'">'. cbHtml($lang['template']['type'][$value['type']]) .'</span></td>
                                                <td><input class="form-checkbox" aria-label="'. cbHtml($value['title'] .': '. $lang['label']['templateAvailable']) .'" data-column="templateAvailable" type="checkbox" name="template[available][]" id="_available-'. $key .'" value="'. $key .'"';
        if( in_array($key, $form->available, true) ) { echo ' checked'; }
        echo '></td>
                                                <td><input class="form-checkbox" aria-label="'. cbHtml($value['title'] .': '. $lang['label']['templateSelectable']) .'" data-column="templateSelectable" type="checkbox" name="template[selectable][]" id="_selectable-'. $key .'" value="'. $key .'"';
        if( in_array($key, $form->selectable, true) ) { echo ' checked'; }
        echo '></td>
                                                <td><input class="form-checkbox" aria-label="'. cbHtml($value['title'] .': '. $lang['label']['templateDefault']) .'" data-column="templateDefault" type="checkbox" name="template[default][]" id="_default-'. $key .'" value="'. $key .'"';
        if( in_array($key, $form->default, true) ) { echo ' checked'; }
        echo '></td>
                                        </tr>'."\n";
    }

    echo "                                    </table>
                                </div>\n";
}
else
{
    echo cbHtml($lang['template']['noContentContainer']);
}

?>
                            </div>

<?php if( $template && count($form->folders) > 1 ) { ?>
                            <div class="card-fieldset _tab-3<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 3 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_container"><?php echo cbHtml($lang['label']['templateContainer']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_container" name="template[container]">
<?php

foreach( $form->folders as $key => $value )
{
    echo '                                            <option value="'. $key .'"'. ( $key === $form->folderId ? ' selected' : '' ) .'>';

    for( $i=0; $i < $value['depth']; $i++) {
        echo " &nbsp; &nbsp;";
    }

    if( $value['depth'] > 0 ) {
        echo ' &rdca; ';
    }

    echo cbHtml($value['title']) ."</option>\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                            </div>
<?php } ?>
                        </div>
                    </div>
                </div>

                <div class="col" style="flex: 0 0 auto; width: 300px">
                    <div class="card">
                        <div class="card-body">
                            <div class="card-fieldset">
                                <div class="card-field">
                                    <div class="card-label required"><label for="_filename"><?php echo cbHtml($lang['label']['filename'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_filename" name="template[filename]" type="text" value="<?php echo cbHtml($form->filename); ?>">
                                    </div>
                                </div>
                                <div class="card-field">
                                    <div class="card-label required"><label for="_label"><?php echo cbHtml($lang['label']['label'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" id="_label" name="template[label]" type="text" value="<?php echo cbHtml($form->label); ?>">
                                    </div>
                                </div>
                                <div class="card-field">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment'] ); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" id="_comment" name="template[comment]" rows="5"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
<?php if( $folder->caching == 'enabled' ) { ?>
<?php if( $folder->cacheChange ) { ?>
                                <div class="card-field">
                                    <div class="card-label"><label for="_cachetime"><?php echo cbHtml($lang['label']['cachetime2'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="template[cachetime]" id="_cachetime" value="<?php echo cbHtml($form->cachetime); ?>">
                                    </div>
                                </div>
<?php } ?>
<?php if( $folder->cachedrop == 'optional' && $template ) { ?>
                                <div class="card-field">
                                    <div class="card-label"><label for="_cachedrop"><?php echo cbHtml($lang['label']['cachedrop'] ); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-checkbox" id="_cachedrop" name="template[cachedrop]" type="checkbox" value="1"<?php if( $form->dropCache ) { echo ' checked'; } ?>>
                                    </div>
                                </div>
<?php } ?>
<?php } ?>
<?php if( $template && $folder->versionControl == 'optional' ) { ?>
                                <div class="card-field">
                                    <div class="card-label"><label for="_newVersion"><?php echo cbHtml($lang['label']['newVersion']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-checkbox" id="_newVersion" name="template[newVersion]" type="checkbox" value="1"<?php if( $form->newVersion ) { echo ' checked'; } ?>>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
<?php if( $usable ) { ?>
                <fieldset class="x">
<?php if( $template ) { ?>
                    <input type="hidden" name="id" value="<?php echo $template->id; ?>">
<?php } ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token($param['action'], $template->id ?? $folder->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
<?php } else { ?>
            </div>
<?php } ?>
        </div>
    </div>
</div>
