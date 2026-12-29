<?php /* Reiter "Einstellungen", Feldtyp Link: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['inputMask']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo cbHtml($lang['field']['mode'][$field['mode']]); ?></p>
                                                </div>
                                            </div>
                                        </div>
<?php if( $field['mode'] == 'checkbox' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['selectAllOption']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['selectAllOption']) && $field['selectAllOption'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( $field['mode'] == 'select' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['emptyOption']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['emptyOption']) && $field['emptyOption'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
<?php if( $field['mode'] == 'lookup' ) { ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['sortable']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-content-toggle">
                                                    <div class="label">
                                                        <span class="toggle-read<?php if( isset($field['sortable']) && $field['sortable'] === TRUE ) { echo ' checked'; } ?>"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<?php } ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['contentContainers']); ?></span></div>
                                            <div class="card-content">
<?php

if( !empty($choices->content) )
{
    echo '                                                <div class="card-content-checkbox">'."\n";

    foreach( cbBuildFlatParentArray($choices->content) as $key => $value )
    {
        echo '                                                    <span class="label">
                                                        <span';

        if( $value['depth'] > 0 ) {
            echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
        }

        echo ' class="checkbox-read';

        if( isset($field['containers']) && in_array( $key, $field['containers'] ) ) {
            echo ' checked';
        }

        echo '"></span>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($value['title']) .'</span></span>
                                                    </span>'."\n";
    }

    unset($key);
    unset($value);
}
else
{
    echo '                                                <div class="card-plaintext">
                                                    <p>'. cbHtml($lang['emptyContainer']) ."</p>\n";
}

?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['mediaContainers']); ?></span></div>
                                            <div class="card-content">
<?php

if( !empty($choices->media) )
{
    echo '                                                <div class="card-content-checkbox">'."\n";

    foreach( cbBuildFlatParentArray($choices->media) as $key => $value )
    {
        echo '                                                    <span class="label">
                                                        <span';

        if( $value['depth'] > 0 ) {
            echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
        }

        echo ' class="checkbox-read';

        if( isset($field['containers']) && in_array( $key, $field['containers'] ) ) {
            echo ' checked';
        }

        echo '"></span>
                                                        <span class="outer"><span class="form-check-label">'. cbHtml($value['title']) .'</span></span>
                                                    </span>'."\n";
    }

    unset($key);
    unset($value);
}
else
{
    echo '                                                <div class="card-plaintext">
                                                    <p>'. cbHtml($lang['emptyContainer']) ."</p>\n";
}

?>
                                                </div>
                                            </div>
                                        </div>
