<?php

use Cube\View\OpenTab;

$tab = new OpenTab($_SESSION[$zone]['tab'] ?? null, [1, 2, 4, ...( $linked['template'] ? [5] : [] ), ...( $linked['query'] ? [6] : [] )]);

?>
<div class="body">
<?php

cbNavMain($lang, $permission, $navMain);
cbNavSub($zone, $navSub['headline'], $navSub['items']);

?>
    <div class="page">
        <div class="sticky">
<?php cbToptabs($toptabs); ?>
            <div class="page-header">
                <div class="col flex-row">
                    <h1><?php echo cbHtml($h1); ?></h1>
                    <span class="badge <?php echo $template->isQuery ? 'badge-pink badge-query' : 'badge-green badge-code'; ?>"><?php echo cbHtml($lang['template']['type'][$template->isQuery ? 'query' : 'code']); ?></span>
<?php

// Früherer Stand
if( $version !== null ) {
    echo '                <span class="badge badge-grey badge-version">'. cbHtml(sprintf($lang['versionX'], $version)) ."</span>\n";
}

if( $template->deleted ) {
    echo '                <span class="badge badge-grey badge-deleted">'. cbHtml($lang['deleted']) ."</span>\n";
}

?>
            </div>
<?php include C_BACKEND_PATH .'tpl/part/buttons.php'; ?>
            </div>
        </div>
<?php include C_BACKEND_PATH .'tpl/part/errors.php'; ?>
<?php if( $canRestore ) { ?>
        <form action="<?php echo $baseUrl .'?'. cbBuildQuery($version === null ? ['id' => $template->id] : ['action' => 'version', 'id' => $template->id, 'version' => $version]); ?>" method="post" accept-charset="utf-8" enctype="multipart/form-data" class="x" id="formRecover">
            <input type="hidden" name="id" value="<?php echo $template->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($version === null ? 'recover' : 'version', $template->id); ?>">
            <input type="hidden" name="recover" value="1">
            <button type="submit" name="recover" value="1"></button>
        </form>
<?php } ?>
        <div class="page-body">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-tabs">
                            <ul>
                                <li><button type="button" data-area="template" data-tab="1"<?php echo $tab->button(1); ?>><span><?php echo cbHtml($lang['tab']['code'] ); ?></span></button></li>
                                <li><button type="button" data-area="template" data-tab="2"<?php echo $tab->button(2); ?>><span><?php echo cbHtml($lang['tab']['availability'] ); ?></span></button></li>
<?php if( $linked['template'] ) { ?>
                                <li><button type="button" data-area="template" data-tab="5"<?php echo $tab->button(5); ?>><span><?php echo cbHtml($lang['tab']['linkedTemplate'] ); ?></span></button></li>
<?php } ?>
<?php if( $linked['query'] ) { ?>
                                <li><button type="button" data-area="template" data-tab="6"<?php echo $tab->button(6); ?>><span><?php echo cbHtml($lang['tab']['linkedQuery'] ); ?></span></button></li>
<?php } ?>
                                <li><button type="button" data-area="template" data-tab="4"<?php echo $tab->button(4); ?>><span><?php echo cbHtml($lang['tab']['info'] ); ?></span></button></li>
                            </ul>
                        </div>
                        <div class="card-body">
                            <div class="card-fieldset _tab-1<?php echo $tab->panel(1); ?>">
                                <div class="card-field">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['code']); ?></span></div>
                                    <div class="card-content">
<?php if( $code != '' ) { ?>
                                        <div class="card-code-read"><?php echo $code; ?></div>
<?php } else { ?>
                                        <div class="card-plaintext"><p><?php echo cbHtml($lang['template']['noCode']); ?></p></div>
<?php } ?>
                                    </div>
                                </div>
                            </div>
                            <div class="card-fieldset _tab-2<?php echo $tab->panel(2); ?>">
<?php

if( $containers )
{
    echo '                                <div class="card-rights">
                                    <table>
                                        <tr>
                                            <th class="first"></th>
                                            <th></th>
                                            <th>'. cbHtml($lang['label']['templateAvailable']) .'</th>
                                            <th>'. cbHtml($lang['label']['templateSelectable']) .'</th>
                                            <th class="last">'. cbHtml($lang['label']['templateDefault']) .'</th>
                                        </tr>'."\n";

    foreach( $containers as $key => $value )
    {
        echo '                                        <tr>
                                            <td';

        if( isset($value['depth']) && $value['depth'] > 0 ) {
            echo ' class="parent" style="padding-left: '. ( $value['depth'] * 30 + 10 ) .'px"';
        }

        echo '>';

        if( isset($value['depth']) && $value['depth'] > 0 ) {
            echo '<span class="root" style="left: '. ( $value['depth'] * 30 - 15 ) .'px"></span>';
        }

        echo cbHtml($value['title']) .'</td>
                                            <td><span class="badge badge-'. ( $value['type'] == 'content' ? 'blue' : 'violet' ) .'">'. cbHtml($lang['template']['type'][$value['type']]) .'</span></td>
                                            <td class="'. ( in_array($key, $template->available, true) ? 'true' : 'false' ) .'"><span></span></td>
                                            <td class="'. ( in_array($key, $template->selectable, true) ? 'true' : 'false' ) .'"><span></span></td>
                                            <td class="'. ( in_array($key, $template->default, true) ? 'true' : 'false' ) .'"><span></span></td>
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
<?php if( $linked['template'] ) { ?>
                            <div class="card-fieldset _tab-5<?php echo $tab->panel(5); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['linkedTemplates']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <ul class="system-list">
<?php

foreach( $linked['template'] as $entry )
{
    echo '                                                <li>'
        . ( $policy->canOpen((int)$entry['folderId'], $entry['visible'] == 1) ? '<a href="'. $baseUrl .'?'. cbBuildQuery(['id' => $entry['id']]) .'">'. cbHtml($entry['filename']) .'</a>' : cbHtml($entry['filename']) )
        . ( $entry['filename'] != $entry['label'] ? ' ('. cbHtml($entry['label']) .')' : '' )
        ."</li>\n";
}

?>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
<?php } ?>
<?php if( $linked['query'] ) { ?>
                            <div class="card-fieldset _tab-6<?php echo $tab->panel(6); ?>">
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['linkedTemplates']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <ul class="system-list">
<?php

foreach( $linked['query'] as $entry )
{
    echo '                                                <li>'
        . ( $policy->canOpen((int)$entry['folderId'], $entry['visible'] == 1) ? '<a href="'. $baseUrl .'?'. cbBuildQuery(['id' => $entry['id']]) .'">'. cbHtml($entry['filename']) .'</a>' : cbHtml($entry['filename']) )
        . ( $entry['filename'] != $entry['label'] ? ' ('. cbHtml($entry['label']) .')' : '' )
        ."</li>\n";
}

?>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
<?php } ?>
                            <div class="card-fieldset _tab-4<?php echo $tab->panel(4); ?>">
<?php

include C_BACKEND_PATH .'tpl/part/history.php';

?>
<?php if( $folder->versionControl != 'disabled' ) { ?>
                                <div class="card-field card-field-inline">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['version']); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo $template->version; ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col" style="flex: 0 0 auto; width: 300px">
                    <div class="card">
                        <div class="card-body">
                            <div class="card-fieldset">
                                <div class="card-field">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['filename'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($template->filename); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-field">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['label'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbHtml($template->label); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php if( !is_null($template->comment) ) { ?>
                                <div class="card-field">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['comment'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php echo cbAutolink(['text' => cbHtml($template->comment ), 'scheme' => false, 'www' => true, 'query' => true, 'fragment' => true, 'cut' => false, 'attributes' => ' target="_blank"']); ?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
<?php if( $folder->caching == 'enabled' ) { ?>
                                <div class="card-field">
                                    <div class="card-label"><span class="label"><?php echo cbHtml($lang['label']['cachetime2'] ); ?></span></div>
                                    <div class="card-content">
                                        <div class="card-plaintext">
                                            <p><?php

// Ohne eigene Dauer gilt die des Ordners
$cachetime = $template->cachetime ?? $folder->cachetime;

if( !$cachetime ) {
    echo cbHtml($lang['template']['noCaching']);
} else {
    $parts = Cube\View\Duration::parts($cachetime, $lang);
    echo cbHtml(Cube\View\Duration::minutes($cachetime, $lang)) . ( $parts === null ? '' : '<br>(= '. cbHtml($parts) .')' );
}

?></p>
                                        </div>
                                    </div>
                                </div>
<?php } ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php

if( $canDelete ) {

if( $deleteAction === 'delete' ) {
    $lightboxButton   = $lang['button']['delete'];
    $lightboxHeadline = $lang['headline']['templateDelete'];
    $lightboxId       = 'lightboxDelete';
    $lightboxWarning  = $lang['template']['warning'];
} else {
    $lightboxButton   = $lang['button']['deleteFinal'];
    $lightboxHeadline = $lang['headline']['templateDeleteFinal'];
    $lightboxId       = 'lightboxDeleteFinal';
    $lightboxWarning  = $lang['template']['warning2'];
}

?>

<div class="modal x" id="<?php echo $lightboxId; ?>">
    <div class="modal-content">
        <div class="modal-header">
            <div class="row">
                <div class="col"><h5><?php echo cbHtml($lightboxHeadline); ?></h5></div>
                <div class="col"><button type="button" class="close"><?php echo cbHtml($lang['closeModal']); ?></button></div>
            </div>
        </div>
        <div class="modal-body">
            <p><?php echo cbHtml($lightboxWarning); ?></p>
        </div>
        <div class="modal-footer">
            <div class="row">
                <div class="col"><button type="button" class="btn btn-ghost btn-white close" data-lightbox="<?php echo $lightboxId; ?>"><?php echo cbHtml($lang['button']['cancel']); ?></button></div>
                <div class="col"><button type="button" class="btn btn-red focus" data-submit="formSubmit"><?php echo cbHtml($lightboxButton); ?></button></div>
            </div>
        </div>
        <form accept-charset="utf-8" action="<?php echo $baseUrl .'?'. cbBuildQuery(['action' => $deleteAction, 'id' => $template->id]); ?>" class="x" enctype="multipart/form-data" id="formSubmit" method="post">
            <input type="hidden" name="id" value="<?php echo $template->id; ?>">
            <input type="hidden" name="hash" value="<?php echo $csrf->token($deleteAction, $template->id); ?>">
            <input type="hidden" name="submitForm" value="1">
            <button type="submit" name="submitForm" value="1"></button>
        </form>
    </div>
    <div class="modal-blur"></div>
</div>
<?php } ?>
