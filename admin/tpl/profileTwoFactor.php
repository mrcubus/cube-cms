<?php /* Reiter "Zwei-Faktor-Anmeldung", eingebunden von profileView.php ($twoFactor ist ein Cube\Profile\TwoFactor) */ ?>
<?php if( !is_null($recoveryCodes) ) { ?>
                            <div class="card-fieldset _tab-5<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 5 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['twoFactor']['codes']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><strong><?php echo cbHtml($lang['twoFactor']['active']); ?></strong></p>
                                            <p><?php echo cbHtml($lang['twoFactor']['codesText']); ?></p>
                                            <pre id="recoveryCodes" style="columns: 2; font-size: 16px; line-height: 1.8; margin: 15px 0; max-width: 300px"><?php echo cbHtml(implode("\n", $recoveryCodes)); ?></pre>
                                        </div>
                                        <a class="btn btn-blue" href="<?php echo cbHtml($recoveryUrl); ?>" style="display: inline-flex"><?php echo cbHtml($lang['twoFactor']['button']['done']); ?></a>
                                    </div>
                                </div>
                            </div>
<?php } elseif( $twoFactor->status === null ) { ?>
                            <div class="card-fieldset _tab-5<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 5 ) { echo ' x'; } ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['twoFactor']['status']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['user']['error'][25]); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
<?php } else { ?>
                            <form action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => 'twoFactor']); ?>" method="post" accept-charset="utf-8" class="card-fieldset _tab-5<?php if( !isset($_SESSION[$zone]['tab']) || $_SESSION[$zone]['tab'] != 5 ) { echo ' x'; } ?>" id="formTwoFactor" style="max-width: 800px">
                                <input type="hidden" name="hash" value="<?php echo $csrf->token('twoFactor'); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['twoFactor']['status']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-content-badge <?php echo $twoFactor->isOn() ? 'green' : 'lightgrey'; ?>"><?php echo cbHtml( $twoFactor->isOn() ? sprintf($lang['twoFactor']['on'], date($_SESSION['dateFormat'], strtotime($twoFactor->status['created']))) : $lang['twoFactor']['off'] ); ?></div>
                                        <div class="card-plaintext">
<?php if( !$twoFactor->isOn() ) { ?>
<?php if( $mustSetUp ) { ?>
                                            <p><strong><?php echo cbHtml($lang['twoFactor']['policy']['setup']); ?></strong></p>
<?php } ?>
                                            <p><?php echo cbHtml($lang['twoFactor']['intro']); ?></p>
<?php } else { ?>
<?php if( $twoFactor->required ) { ?>
                                            <p><?php echo cbHtml($lang['twoFactor']['policy']['locked']); ?></p>
<?php } ?>
                                            <p><?php echo cbHtml(sprintf($lang['twoFactor']['codesLeft'], $twoFactor->status['codes'])); ?></p>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
<?php if( !is_null($setup) ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['twoFactor']['scan']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($lang['twoFactor']['scanText']); ?></p>
                                            <div id="twoFactorQr"<?php echo cbPart('qrCode', ['uri' => $setup['uri']]); ?> style="background: #fff; height: 220px; margin: 10px 0; width: 220px"></div>
                                            <p><?php echo cbHtml($lang['twoFactor']['key']); ?><br><code style="font-size: 15px; line-height: 1.8"><?php echo cbHtml(implode(' ', str_split($setup['key'], 4))); ?></code></p>
                                        </div>
                                    </div>
                                </div>
<?php } else { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_password"><?php echo cbHtml($lang['label']['passwordCurrent']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="password" name="password" id="_password" value="" autocomplete="current-password">
                                    </div>
                                </div>
<?php } ?>
<?php if( !is_null($setup) || $twoFactor->isOn() ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label required"><label for="_code"><?php echo cbHtml($lang['twoFactor']['code']); ?></label></div>
                                    <div class="card-content">
                                        <input class="form-input" type="text" name="code" id="_code" value="" maxlength="20" autocomplete="one-time-code" autocapitalize="none" spellcheck="false">
                                        <small class="form-hint"><?php echo cbHtml( $lang['twoFactor'][ $twoFactor->isOn() ? 'codeHint' : 'codeHintSetup' ] ); ?></small>
                                    </div>
                                </div>
<?php } ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"></div>
                                    <div class="card-content">
                                        <div style="display: flex; flex-wrap: wrap; gap: 10px">
<?php if( $twoFactor->isOn() ) { ?>
                                            <button type="submit" class="btn btn-blue" name="step" value="codes"><?php echo cbHtml($lang['twoFactor']['button']['codes']); ?></button>
<?php if( !$twoFactor->required ) { ?>
                                            <button type="submit" class="btn btn-red" name="step" value="disable"><?php echo cbHtml($lang['twoFactor']['button']['disable']); ?></button>
<?php } ?>
<?php } elseif( !is_null($setup) ) { ?>
                                            <button type="submit" class="btn btn-green" name="step" value="confirm"><?php echo cbHtml($lang['twoFactor']['button']['confirm']); ?></button>
                                            <button type="submit" class="btn btn-ghost btn-white" name="step" value="cancel"><?php echo cbHtml($lang['button']['cancel']); ?></button>
<?php } else { ?>
                                            <button type="submit" class="btn btn-blue" name="step" value="start"><?php echo cbHtml($lang['twoFactor']['button']['next']); ?></button>
<?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </form>
<?php } ?>
<?php if( !is_null($setup) ) { ?>
                            <script src="<?php echo C_BACKEND_URL; ?>js/qrcode/qrcode.js"></script>
<?php } ?>
