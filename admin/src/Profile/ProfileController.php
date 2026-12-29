<?php

namespace Cube\Profile;

use Cube\App;
use Cube\Http\AreaController;
use Cube\Http\Request;
use Cube\Http\Response;
use Cube\User\AccountRepository;
use Cube\User\User;
use Cube\User\UserAccounts;

/* PROFIL – eigene Angaben, E-Mail-Adresse, Passwort und Zwei-Faktor-Anmeldung */

final class ProfileController extends AreaController
{
    protected const ZONE = 'profile';
    protected const AREA = 'profile';

    // Reiter "Zwei-Faktor-Anmeldung"
    private const TWO_FACTOR_TAB = 5;

    private readonly ProfileRepository $profiles;
    private readonly UserAccounts $accounts;
    private readonly ProfileService $service;
    private readonly TwoFactor $twoFactor;

    // Vorgeschriebene Zwei-Faktor-Anmeldung fehlt noch: Es gibt nur die Einrichtung (siehe SessionGuard)
    private readonly bool $mustSetUp;

    public function __construct(
        App $app
    )
    {
        parent::__construct($app);

        $this->profiles = new ProfileRepository($app->pdo, C_TABLEPREFIX);
        $this->accounts = new UserAccounts($app->pdo, $app->permission);
        $this->service = new ProfileService($this->profiles, new AccountRepository($app->pdo, C_TABLEPREFIX), $this->accounts, $app->lang,
            fn(bool $success, string $text) => self::notify(self::AREA, $success, $text)
        );
        $this->twoFactor = new TwoFactor($app->pdo, $app->lang, (int)$app->permission['userId'], $app->access->ugcId());
        $this->mustSetUp = (bool)$app->permission['twoFactorSetup'];
    }

    public function handle(
        Request $request
    ): Response
    {
        $user = $this->attempt('find', fn() => $this->profiles->find($this->app->access->ugcId()));

        if( !$user ) {
            return Response::redirect(C_BACKEND_URL);
        }

        if( $this->mustSetUp ) {
            $this->openTwoFactorTab();
        }

        $this->app->touch();

        return match( $request->action ) {
            null        => $this->show($user),
            'edit'      => $this->mustSetUp ? $this->redirect() : $this->edit($request, $user),
            'twoFactor' => $this->changeTwoFactor($request, $user),
            default     => $this->redirect()
        };
    }

    protected function navigation(): array
    {
        return ['navMain' => 'profile'];
    }

    private function openTwoFactorTab(): void
    {
        $_SESSION[self::ZONE]['tab'] = self::TWO_FACTOR_TAB;
    }



    // Lesen ---------------------------------------------------------------------------------------

    private function show(
        User $user,
        ?string $error = null,
        ?array $recoveryCodes = null  # Neue Notfall-Codes, sie stehen nur in dieser Antwort
    ): Response
    {
        // Weder Knopf noch Kürzel, solange die vorgeschriebene Einrichtung fehlt oder Notfall-Codes zu sehen sind: Man soll
        // die Seite dann nicht versehentlich verlassen
        $canEdit = !$this->mustSetUp && $recoveryCodes === null;

        return $this->page('profileView.php', [
            'h1' => $this->lang['headline']['profile'],
            'buttons' => $canEdit ? [$this->button('edit', 'blue', $this->url('edit'), 'pencil')] : [],
            'script' => $canEdit ? cbShortcut('e', $this->url('edit')) : null,
            'errors' => $error === null ? [] : [$error],
            'notices' => self::takeNotices(self::AREA),
            'user' => $user,
            'languages' => $this->accounts->languages(),
            'mustSetUp' => $this->mustSetUp,
            'twoFactor' => $this->twoFactor,
            'setup' => $recoveryCodes === null ? $this->twoFactor->setup($user->email) : null,
            'recoveryCodes' => $recoveryCodes,
            'recoveryUrl' => $recoveryCodes === null ? null : $this->nextUrl()
        ]);
    }

    // Wohin nach den Notfall-Codes? Nach einer vorgeschriebenen Einrichtung zur ursprünglich gewünschten Seite.
    private function nextUrl(): string
    {
        if( !$this->mustSetUp ) {
            return $this->url();
        }

        $url = $_SESSION['redirectTo'] ?? C_BACKEND_URL .'dashboard/';
        unset($_SESSION['redirectTo']);

        return $url;
    }



    // Bearbeiten ----------------------------------------------------------------------------------

    private function edit(
        Request $request,
        User $user
    ): Response
    {
        $post = $request->postArray('profile');

        $form = match( true ) {
            !$request->isSubmitted()               => $this->service->form($user),
            !$this->csrf->valid($request, 'edit')  => $this->service->expired($user, $post),
            default                                => $this->service->save($user, $post)
        };

        // Gespeichert
        if( $form === null ) {
            return $this->redirect();
        }

        include_once C_BACKEND_PATH .'function/function.cbPasswordCriteriaList.php';

        return $this->page('profileEdit.php', [
            'h1' => $this->lang['headline']['profile'],
            'buttons' => [
                ['ghost' => true, 'leave' => true] + $this->button('cancel', 'white', $this->url()),
                ['dataSubmit' => 'formSubmit'] + $this->button('save', 'green', icon: 'check')
            ],
            'script' => cbShortcut('Escape', $this->url()) . cbShortcutSave('formSubmit'),
            'errors' => $form->errors,
            'formUrl' => $this->url('edit'),
            'user' => $user,
            'form' => $form,
            'twoFactor' => $this->twoFactor
        ]);
    }



    // Zwei-Faktor-Anmeldung -----------------------------------------------------------------------

    // Schritt aus dem Reiter ausführen, ohne Schritt nur den Reiter öffnen (Link in der Bearbeiten-Ansicht)
    private function changeTwoFactor(
        Request $request,
        User $user
    ): Response
    {
        $this->openTwoFactorTab();

        $step = $request->post('step');

        if( $step === null || $this->twoFactor->status === null ) {
            return $this->redirect();
        }

        if( !$this->csrf->valid($request, 'twoFactor') ) {
            return $this->show($user, $this->lang['login']['expired']);
        }

        $password = is_string($request->post('password')) ? $request->post('password') : null;
        $code = $request->post('code');

        // Einschalten geht nur, wenn ausgeschaltet, und umgekehrt. Sonst wurde abgebrochen oder der Stand hat sich inzwischen
        // geändert, z.B. weil die Seite neu geladen wurde.
        $result = match( [$this->twoFactor->isOn(), $step] ) {
            [false, 'start']  => $this->twoFactor->start($password),
            [false, 'confirm'] => $this->twoFactor->confirm($code),
            [true, 'codes']   => $this->twoFactor->renewCodes($password, $code),
            [true, 'disable'] => $this->twoFactor->disable($password, $code),
            default           => $this->twoFactor->cancel()
        };

        if( is_array($result) ) {
            return $this->show($user, null, $result);
        }

        if( $result !== null ) {
            return $this->show($user, $result);
        }

        if( $step === 'disable' && $this->twoFactor->isOn() ) {
            self::notify(self::AREA, true, $this->lang['twoFactor']['disabled']);
        }

        return $this->redirect();
    }
}