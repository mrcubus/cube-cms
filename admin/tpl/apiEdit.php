<?php

use Cube\View\OpenTab;

$tab = new OpenTab($_SESSION[$zone]['tab'] ?? null, [1, 2, 5, 3]);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub('settings', $navSub['headline'], $navSub['items']);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php

// Status
echo '                <span class="badge badge-'. ( $form->isActive() ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$form->isActive() ? 'active' : 'inactive']) ."</span>\n";

?>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
        </div>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
        <div class="page-body">
            <form action="<?php echo $formUrl; ?>" class="row" accept-charset="utf-8" enctype="multipart/form-data" id="formSubmit" method="post">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="settingsApi" data-tab="1"<?php echo $tab->button(1); ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="2"<?php echo $tab->button(2); ?>><span><?php echo cbHtml($lang['tab']['settings'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="5"<?php echo $tab->button(5); ?>><span><?php echo cbHtml($lang['tab']['rightsApi'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsApi" data-tab="3"<?php echo $tab->button(3); ?>><span><?php echo cbHtml($lang['tab']['status'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">

                            <div class="card-fieldset _tab-1<?php echo $tab->panel(1); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="api[name]" id="_name" value="<?php echo cbHtml($form->name); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" id="_comment" name="api[comment]" rows="10" maxlength="2000"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php echo $tab->panel(2); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_issuer"><?php echo cbHtml($lang['label']['apiIssuer']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="api[issuer]" id="_issuer" value="<?php echo cbHtml($form->issuer); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-5<?php echo $tab->panel(5); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_groups"><?php echo cbHtml($lang['label']['groups']); ?></label></div>
                                    <div class="card-content">
<?php

if( $form->tree ) { ?>
                                        <div class="card-content-checkbox _groups">
                                            <label for="_groups">
                                                <input class="form-checkbox" data-cb="checkAll" type="checkbox" name="checkbox[groups][]" id="_groups" value="all">
                                                <span class="outer"><span class="form-check-label"><?php echo cbHtml($lang['field']['all']); ?></span></span>
                                            </label>
                                            <div class="all"></div>
<?php

foreach( $form->tree as $key => $value )
{
    echo '                                            <label';

    if( $value['depth'] > 0 ) {
        echo ' style="margin-left: '. ($value['depth'] * 30) .'px"';
    }

    echo ' for="_cb_'. $key .'">
                                                <input class="form-checkbox" type="checkbox" name="api[groups][]" value="'. $key .'" id="_cb_'. $key .'"';

    if( in_array($key, $form->groupIds, true) ) {
        echo ' checked';
    }

    echo '>
                                                <span class="outer"><span class="form-check-label">'. cbHtml($value['name']) .'</span></span>
                                            </label>'."\n";
}

?>
                                        </div>
                                    </div>
<?php } else { ?>
                                    <div class="card-plaintext">
                                        <p><?php echo cbHtml($lang['apiNoGroups']); ?></p>
                                    </div>
<?php } ?>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-3<?php echo $tab->panel(3); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_status"><?php echo cbHtml($lang['label']['status']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_status" name="api[status]">
<?php

$status = cbSortAlphabet([
    'active' => $lang['status']['active'],
    'inactive' => $lang['status']['inactive']
]);

foreach( $status as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"';

    if( $form->status === $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_valid"><?php echo cbHtml($lang['label']['valid']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_valid" name="api[valid]"<?php echo cbPart('showWhen', ['[data-parent=valid]' => ['limited']]); ?>>
<?php

$valid = cbSortAlphabet([
    'limited' => $lang['limited'],
    'permanent' => $lang['permanent']
]);

foreach( $valid as $key => $value )
{
    echo '                                            <option value="'. cbHtml($key) .'"';

    if( ( $form->limited ? 'limited' : 'permanent' ) === $key ) {
        echo ' selected';
    }

    echo '>'. cbHtml($value) .'</option>'."\n";
}

?>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label required"><label for="_validFromDate"><?php echo cbHtml($lang['label']['validFrom']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div><input class="form-input" id="_validFromDate" name="api[validFrom][date]" type="date" value="<?php echo cbHtml($form->period->from['date']); ?>"></div>
                                            <div><input class="form-input" id="_validFromTime" aria-label="<?php echo cbHtml($lang['label']['validFrom'] .': '. $lang['aria']['time']); ?>" name="api[validFrom][time]" type="time" value="<?php echo cbHtml($form->period->from['time']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label required"><label for="_validTillDate"><?php echo cbHtml($lang['label']['validTill']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div><input class="form-input" id="_validTillDate" name="api[validTill][date]" type="date" value="<?php echo cbHtml($form->period->till['date']); ?>"></div>
                                            <div><input class="form-input" id="_validTillTime" aria-label="<?php echo cbHtml($lang['label']['validTill'] .': '. $lang['aria']['time']); ?>" name="api[validTill][time]" type="time" value="<?php echo cbHtml($form->period->till['time']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $api ) { ?>
                    <input type="hidden" name="id" value="<?php echo $api->id; ?>">
<?php } ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token($api ? 'edit' : 'new', $api?->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
