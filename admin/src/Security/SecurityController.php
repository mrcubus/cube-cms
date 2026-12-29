<?php

namespace Cube\Security;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;

/* EINSTELLUNGEN: Sicherheit – Pflicht zur Zwei-Faktor-Anmeldung, nur für Superadmins */

final class SecurityController extends AreaController
{
    protected const ZONE = 'settingsSecurity';
    protected const AREA = 'security';

    private const ITEMS_PER_PAGE = 25;

    private readonly SecurityRepository $security;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $this->security = new SecurityRepository($app->pdo, C_TABLEPREFIX);

        require_once C_BACKEND_PATH .'function/function.cbTwoFactorPolicy.php';
        require_once C_BACKEND_PATH .'function/function.cbTwoFactorRead.php';
    }

    public function handle(
        Request $request
    ): Response
    {
        if( !$this->app->access->isSuperadmin() ) {
            return $this->toDashboard();
        }

        if( $request->action !== null ) {
            return $this->redirect();
        }

        $this->app->touch();

        // Stufe (null = nicht lesbar) und eigene Zwei-Faktor-Anmeldung: Ohne sie lässt sich keine Pflicht einschalten
        $policy = cbTwoFactorPolicyRead($this->app->pdo);
        $protected = is_array(cbTwoFactorRead($this->app->pdo, (int)$this->app->permission['userId']));
        $error = $policy === null ? $this->lang['user']['error'][25] : null;

        if( $policy !== null && $request->isSubmitted() )
        {
            $error = $this->save($request, $protected);

            // Neu laden, damit ein Aktualisieren der Seite nicht erneut speichert
            if( $error === null ) {
                self::notify(self::AREA, true, $this->lang['twoFactor']['policy']['saved']);
                return $this->redirect();
            }
        }

        // Konten ohne Zwei-Faktor-Anmeldung, null = nicht lesbar
        $page = max(1, (int)$request->param['page']);
        $accounts = $this->attempt('accounts', fn() => $this->security->unprotectedAccounts($page, self::ITEMS_PER_PAGE));

        // Die Seite gibt es nicht (mehr)
        if( $accounts && $page > 1 && !$accounts['items'] ) {
            return $this->redirect();
        }

        include_once C_BACKEND_PATH .'function/function.cbPagination.php';

        return $this->page('security.php', [
            'h1' => $this->lang['navSub']['security'],
            'buttons' => $policy === null ? [] : [['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')],
            'script' => $policy === null ? null : cbShortcutSave('formSubmit'),
            'notices' => [
                ...( $error === null ? [] : [['type' => 'error', 'text' => $error]] ),
                ...self::takeNotices(self::AREA)
            ],
            'policy' => $policy,
            'protected' => $protected,
            'accounts' => $accounts,
            'pagination' => $accounts && $accounts['missing'] > self::ITEMS_PER_PAGE
                ? cbPagination($this->lang, $request->param, '', '', $accounts['missing'], $page, self::ITEMS_PER_PAGE, $this->url())
                : null
        ]);
    }

    // Rückgabe: Fehlermeldung, null = gespeichert
    private function save(
        Request $request,
        bool $protected
    ): ?string
    {
        $policy = $request->post('policy');
        $failed = $this->lang['user']['error'][25];

        if( !$this->csrf->valid($request, 'save') ) {
            return $this->lang['login']['expired'];
        }

        if( !in_array($policy, SecurityRepository::POLICIES, true) ) {
            return $failed;
        }

        if( $policy !== 'none' && !$protected ) {
            return $this->lang['twoFactor']['policy']['own'];
        }

        return $this->attempt('save', function() use ( $policy ): bool {
            $this->security->savePolicy($policy);
            return true;
        }, false) ? null : $failed;
    }
}