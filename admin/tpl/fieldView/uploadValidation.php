<?php /* Reiter "Validierung", Feldtyp Upload: lesen */ ?>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['filesizeMin']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['filesizeMin']) ? cbHtml( number_format($field['filesizeMin'], 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang[$field['filesizeMinUnit']] ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['filesizeMax']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['filesizeMax']) ? cbHtml( number_format($field['filesizeMax'], 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang[$field['filesizeMaxUnit']] ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['widthMin']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['widthMin']) ? cbHtml( number_format($field['widthMin'], 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang['pixel'] ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['widthMax']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['widthMax']) ? cbHtml( number_format($field['widthMax'], 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang['pixel'] ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['heightMin']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['heightMin']) ? cbHtml( number_format($field['heightMin'], 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang['pixel'] ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['heightMax']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php echo ( !empty($field['heightMax']) ? cbHtml( number_format($field['heightMax'], 0, $lang['decPoint'], $lang['thousandsSep']) .' '. $lang['pixel'] ) : '' ); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['filetypeAllowed']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext">
                                                    <p><?php if( $field['filetypeAllowed'] != '' ) { echo cbHtml($field['filetypeAllowed']); } ?></p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card-field card-field-inline">
                                            <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['filetypeForbidden']); ?></span></div>
                                            <div class="card-content">
                                                <div class="card-plaintext"><?php

if( !is_null($field['filetypeForbidden']) )
{
    echo "\n                                                    <p>";

    $filetypes = '';

    foreach( explode(',', $field['filetypeForbidden']) as $filetype )
    {
        $filetypes .= '<span class="tag">'. cbHtml($filetype) .'</span> ';
    }

    echo trim($filetypes);

    unset($filetype);

    echo "</p>
                                                ";
}

?></div>
                                            </div>
                                        </div>
