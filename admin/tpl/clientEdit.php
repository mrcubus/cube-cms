<?php

use Cube\View\OpenTab;

$tab = new OpenTab($_SESSION[$zone]['tab'] ?? null, [1, 2]);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub('settings', $navSub['headline'], $navSub['items']);

?>
    <div class="page">
<?php cbToptabs($toptabs); ?>
        <div class="page-header">
            <div class="col flex-row">
                <h1><?php echo cbHtml($h1); ?></h1>
<?php echo '                <span class="badge badge-'. ( $form->isActive() ? 'green badge-active' : 'lightgrey badge-inactive' ) .'">'. cbHtml($lang['status'][$form->isActive() ? 'active' : 'inactive']) ."</span>\n"; ?>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
        <div class="page-body">
            <form action="<?php echo $formUrl; ?>" class="row" method="post" accept-charset="utf-8" enctype="multipart/form-data" id="formSubmit">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="settingsClient" data-tab="1"<?php echo $tab->button(1); ?>><span><?php echo cbHtml($lang['tab']['general'] ); ?></span></button></li>
                                <li><button type="button" data-area="settingsClient" data-tab="2"<?php echo $tab->button(2); ?>><span><?php echo cbHtml($lang['tab']['settings']); ?></span></button></li>
                            </ul>
                        </div>

                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php echo $tab->panel(1); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_name"><?php echo cbHtml($lang['label']['name']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="client[name]" id="_name" value="<?php echo cbHtml($form->name); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_comment"><?php echo cbHtml($lang['label']['comment']); ?></label></div>
                                    <div class="card-content">
                                        <textarea class="form-textarea" name="client[comment]" id="_comment" rows="5"><?php echo cbHtml($form->comment); ?></textarea>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_protocol"><?php echo cbHtml($lang['label']['protocol']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="client[protocol]" id="_protocol" value="<?php echo cbHtml($form->protocol); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_domain"><?php echo cbHtml($lang['label']['domain']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="client[domain]" id="_domain" value="<?php echo cbHtml($form->domain); ?>">
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_port"><?php echo cbHtml($lang['label']['port']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="client[port]" id="_port" value="<?php echo cbHtml($form->port); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="card-fieldset _tab-2<?php echo $tab->panel(2); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_status"><?php echo cbHtml($lang['label']['status']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_status" name="client[status]">
                                            <option value="active"<?php if( $form->status == 'active' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['status']['active'] ); ?></option>
                                            <option value="inactive"<?php if( $form->status == 'inactive' ) { echo ' selected'; } ?>><?php echo cbHtml($lang['status']['inactive'] ); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><label for="_valid"><?php echo cbHtml($lang['label']['valid']); ?></label></div>
                                    <div class="card-content">
                                        <select class="form-select form-select-fit" id="_valid" name="client[valid]"<?php echo cbPart('showWhen', ['[data-parent=valid]' => ['limited']]); ?>>
                                            <option value="permanent"<?php if( !$form->limited ) { echo ' selected'; } ?>><?php echo cbHtml($lang['permanent'] ); ?></option>
                                            <option value="limited"<?php if( $form->limited ) { echo ' selected'; } ?>><?php echo cbHtml($lang['limited'] ); ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label required"><label for="_validFromDate"><?php echo cbHtml($lang['label']['validFrom']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div><input class="form-input" type="date" name="client[validFrom][date]" id="_validFromDate" value="<?php echo cbHtml($form->period->from['date']); ?>"></div>
                                            <div><input class="form-input" type="time" name="client[validFrom][time]" aria-label="<?php echo cbHtml($lang['label']['validFrom'] .': '. $lang['aria']['time']); ?>" id="_validFromTime" value="<?php echo cbHtml($form->period->from['time']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field card-field-inline<?php if( !$form->limited ) { echo ' x'; } ?>" data-parent="valid">
                                    <div class="card-label"><label for="_validTillDate"><?php echo cbHtml($lang['label']['validTill']); ?></label></div>
                                    <div class="card-content">
                                        <div class="row row-short">
                                            <div><input class="form-input" type="date" name="client[validTill][date]" id="_validTillDate" value="<?php echo cbHtml($form->period->till['date']); ?>"></div>
                                            <div><input class="form-input" type="time" name="client[validTill][time]" aria-label="<?php echo cbHtml($lang['label']['validTill'] .': '. $lang['aria']['time']); ?>" id="_validTillTime" value="<?php echo cbHtml($form->period->till['time']); ?>"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <fieldset class="x">
<?php if( $client ) { ?>
                    <input type="hidden" name="id" value="<?php echo $client->id; ?>">
<?php } ?>
                    <input type="hidden" name="hash" value="<?php echo $csrf->token($client ? 'edit' : 'new', $client?->id); ?>">
                    <input type="hidden" name="submitForm" value="1">
                    <button type="submit" name="submitForm" value="1"></button>
                </fieldset>
            </form>
        </div>
    </div>
</div>
