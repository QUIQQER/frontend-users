<?php

namespace QUI\FrontendUsers\Tests\Integration;

use QUI;
use QUI\FrontendUsers\AccountMenu;
use QUI\FrontendUsers\Handler;
use QUI\FrontendUsers\Controls\Address\Address;
use QUI\FrontendUsers\Controls\Auth\FrontendLogin;
use QUI\FrontendUsers\Controls\Bricks\AuthContent;
use QUI\FrontendUsers\Controls\Login;
use QUI\FrontendUsers\Controls\Profile;
use QUI\FrontendUsers\Controls\Profile\Address as ProfileAddress;
use QUI\FrontendUsers\Controls\Profile\ChangePassword;
use QUI\FrontendUsers\Controls\Profile\DeleteAccount;
use QUI\FrontendUsers\Controls\Profile\TwoFactorAuthentication;
use QUI\FrontendUsers\Controls\Profile\UserAvatar;
use QUI\FrontendUsers\Controls\Profile\UserData;
use QUI\FrontendUsers\Controls\ProfileBar;
use QUI\FrontendUsers\Controls\Registration;
use QUI\FrontendUsers\Controls\RegistrationSignUp;
use QUI\FrontendUsers\Controls\UserIcon;
use QUI\FrontendUsers\Registrars\Email\Control as EmailControl;
use QUI\FrontendUsers\Tests\Support\DatabaseTestCase;

class ControlRenderingTest extends DatabaseTestCase
{
    public function testAccountRendersCurrentSessionBeforeJavaScriptLoads(): void
    {
        $Icon = new UserIcon();
        self::replaceSessionUser(QUI::getUsers()->getNobody());
        self::assertStringNotContainsString('data-items=', $Icon->getBody());

        $Alice = $this->createUser(true, ['firstname' => 'Alice']);
        $Bob = $this->createUser(true, ['firstname' => 'Bob']);
        foreach ([[$Alice, $Bob], [$Bob, $Alice]] as [$User, $OtherUser]) {
            self::replaceSessionUser($User);
            $html = $Icon->getBody();
            self::assertStringContainsString('data-items=', $html);
            self::assertStringContainsString($User->getName(), $html);
            self::assertStringContainsString($User->getAttribute('email'), $html);
            self::assertStringNotContainsString($OtherUser->getName(), $html);
            self::assertStringNotContainsString($OtherUser->getAttribute('email'), $html);
            self::assertStringContainsString('aria-haspopup="menu"', $html);
        }
    }

    public function testGuestLoginHeaderUsesOnlyTextFromTheCurrentProjectLanguage(): void
    {
        self::replaceSessionUser(QUI::getUsers()->getNobody());
        $Project = $this->createStub(QUI\Projects\Project::class);
        $Project->method('getLang')->willReturn('de');
        $settings = [
            'frontendUsers.account.loginLogoMaxHeight' => '48',
            'frontendUsers.account.loginTitle' => '{"de":"Hallo <Anna>","en":"Welcome"}',
            'frontendUsers.account.loginIntro' => '{"en":"English only"}'
        ];
        $Project->method('getConfig')->willReturnCallback(
            static fn ($key = false) => $key === false ? $settings : ($settings[$key] ?? false)
        );
        $Icon = new UserIcon(['Project' => $Project, 'registrationMode' => 'hidden']);
        $html = $Icon->getBody();

        self::assertStringContainsString('data-login-header-centered', $html);
        self::assertStringContainsString('data-login-logo-max-height="48"', $html);
        self::assertStringContainsString('data-login-title="Hallo &lt;Anna&gt;"', $html);
        self::assertStringContainsString('data-login-intro=""', $html);
    }

    public function testTriggerAndHeaderShareUnicodeInitials(): void
    {
        $User = $this->createUser(true);
        self::replaceSessionUser($User);
        $names = [
            ['Éva', 'Özil', 'ÉÖ'],
            ["e\u{301}va", 'ßeta', "E\u{301}ß"],
            ['Änne', '', 'Ä'],
            ['', '草野', '草'],
            ['', '', mb_strtoupper(mb_substr($User->getUsername(), 0, 1))]
        ];
        foreach ($names as [$first, $last, $expected]) {
            $User->setAttribute('firstname', $first);
            $User->setAttribute('lastname', $last);
            $html = (new UserIcon())->getBody();
            $document = new \DOMDocument();
            $document->loadHTML('<meta charset="utf-8">' . $html, LIBXML_NOERROR);
            $xpath = new \DOMXPath($document);
            self::assertSame($expected, $xpath->evaluate('normalize-space(//button[@data-name="account"])'));
            self::assertSame($expected, $xpath->evaluate(
                'normalize-space(//template[@data-name="account-header"]'
                . '//*[contains(concat(" ", normalize-space(@class), " "), " quiqqer-account__avatar ")])'
            ));
            self::assertStringContainsString($User->getAttribute('email'), $html);
        }
    }

    public function testGuestRegistrationFollowsTreeOrderAndExplicitModes(): void
    {
        $Project = QUI::getRewrite()->getProject() ?? QUI::getProjectManager()->getStandard();
        self::replaceSessionUser(QUI::getUsers()->getNobody());
        $base = random_int(700000000, 799999990);
        $add = static function (int $offset, int $parent, string $type, int $position, int $active = 1) use ($Project, $base) {
            $id = $base + $offset;
            self::getConnection()->insert($Project->table(), [
                'id' => $id,
                'name' => 'account-page-' . $id,
                'type' => $type,
                'active' => $active,
                'deleted' => 0,
                'order_field' => $position,
                'c_user' => '5',
                'e_user' => '5',
                'c_date' => date('Y-m-d H:i:s'),
                'e_date' => date('Y-m-d H:i:s')
            ]);
            self::getConnection()->insert($Project->table() . '_relations', ['parent' => $parent, 'child' => $id]);
            return $id;
        };
        self::assertSame('', AccountMenu::registrationUrl([], $Project, 'auto'));
        $parent = $add(0, 1, 'standard', 0);
        $regular = $add(1, 1, Handler::SITE_TYPE_REGISTRATION, 1);
        $inactive = $add(2, 1, Handler::SITE_TYPE_REGISTRATION_SIGNUP, 0, 0);
        self::assertSame($Project->get($regular)->getUrlRewritten(), AccountMenu::registrationUrl([], $Project, 'auto'));
        $alternative = $add(3, 1, Handler::SITE_TYPE_REGISTRATION_SIGNUP, 3);
        $first = $add(4, $base, Handler::SITE_TYPE_REGISTRATION_SIGNUP, 20);
        self::assertSame($Project->get($first)->getUrlRewritten(), AccountMenu::registrationUrl([], $Project, 'auto'));
        $targets = [$Project->getLang() => $Project->get($parent)->getUrl()];
        self::assertSame('manual', AccountMenu::registrationMode(null, json_encode($targets)));
        self::assertSame('auto', AccountMenu::registrationMode('auto', $targets));
        self::assertSame($Project->get($parent)->getUrlRewritten(), AccountMenu::registrationUrl($targets, $Project));
        $OtherProject = $this->createStub(QUI\Projects\Project::class);
        $OtherProject->method('getName')->willReturn('another-project');
        $OtherProject->method('getLang')->willReturn($Project->getLang());
        self::assertSame('', AccountMenu::registrationUrl($targets, $OtherProject));
        self::assertSame('', AccountMenu::registrationUrl($targets, $Project, 'hidden'));
        self::assertSame('', AccountMenu::registrationUrl(['unused' => $Project->get($parent)->getUrl()], $Project));
        $options = ['Project' => $Project, 'registrationSites' => $targets];
        $dropdown = new UserIcon($options + ['registrationPlacement' => 'dropdown']);
        self::assertStringContainsString('aria-haspopup="menu"', $dropdown->getBody());
        $dialog = new UserIcon($options + ['registrationPlacement' => 'dialog', 'registrationStyle' => 'button']);
        self::assertStringContainsString('aria-haspopup="dialog"', $dialog->getBody());
        self::assertStringContainsString('data-registration-style="button"', $dialog->getBody());
        $hidden = new UserIcon($options + ['registrationMode' => 'hidden']);
        self::assertStringContainsString('data-registration-url=""', $hidden->getBody());
        self::assertStringContainsString('aria-haspopup="dialog"', $hidden->getBody());
        $inactiveLink = 'index.php?' . http_build_query([
            'project' => $Project->getName(),
            'lang' => $Project->getLang(),
            'id' => $inactive
        ]);
        self::assertSame('', AccountMenu::registrationUrl([$Project->getLang() => $inactiveLink], $Project));
        $Permissions = QUI::getPermissionManager();
        $Permissions->addPermission([
            'name' => 'quiqqer.projects.site.view', 'title' => 'View', 'desc' => '',
            'area' => 'site', 'type' => 'users_and_groups', 'defaultvalue' => ''
        ]);
        $Permissions->setSitePermissions($Project->get($first), [
            'quiqqer.projects.site.view' => 'u' . $this->createUser(true)->getUUID()
        ], QUI::getUsers()->getSystemUser());
        $Permissions->setSitePermissions($Project->get($alternative), [
            'quiqqer.projects.site.view' => 'g' . QUI\Groups\Manager::GUEST_ID
        ], QUI::getUsers()->getSystemUser());
        self::assertSame('', AccountMenu::registrationUrl([$Project->getLang() => $Project->get($first)->getUrl()], $Project));
        self::assertSame($Project->get($alternative)->getUrlRewritten(), AccountMenu::registrationUrl([], $Project, 'auto'));
    }

    public function testAccountIncludesOnlyAvailableProfileLinks(): void
    {
        $Project = QUI::getRewrite()->getProject() ?? QUI::getProjectManager()->getStandard();
        $id = random_int(700000000, 799999999);
        self::getConnection()->insert($Project->table(), [
            'id' => $id,
            'name' => 'phpunit-account-profile',
            'type' => QUI\FrontendUsers\Handler::SITE_TYPE_PROFILE,
            'active' => 1,
            'deleted' => 0,
            'c_user' => '5',
            'e_user' => '5',
            'c_date' => date('Y-m-d H:i:s'),
            'e_date' => date('Y-m-d H:i:s')
        ]);
        self::getConnection()->insert($Project->table() . '_relations', ['parent' => 1, 'child' => $id]);

        $prefix = 'quiqqer.frontendUsers.profile.view.user.';
        $Permissions = QUI::getPermissionManager();
        foreach (['data', 'address'] as $setting) {
            $Permissions->addPermission([
                'name' => $prefix . $setting, 'title' => $setting, 'desc' => '',
                'area' => 'user', 'type' => 'bool', 'defaultvalue' => 0
            ]);
        }
        $Icon = new UserIcon(['Project' => $Project, 'menuId' => 0]);
        $profileUrl = $Project->get($id)->getUrlRewritten();
        foreach ([true, false] as $allowed) {
            $User = $this->createUser(true);
            $Permissions->setPermissions($User, [
                $prefix . 'data' => (int)$allowed,
                $prefix . 'address' => (int)!$allowed
            ], QUI::getUsers()->getSystemUser());
            self::replaceSessionUser($User);

            $this->setPackageConfig('profileBar', 'showToProfile', 1);
            foreach (['' => !$allowed, '["user.data"]' => false, '["user.address"]' => !$allowed, '[]' => false] as $saved => $address) {
                $document = new \DOMDocument();
                $Config = QUI\Projects\Manager::getConfig();
                $previous = $Config->getSection($Project->getName());
                try {
                    $Config->setValue($Project->getName(), 'frontendUsers.account.shortcuts', $saved);
                    $Project->refresh();
                    $document->loadHTML($Icon->getBody(), LIBXML_NOERROR);
                } finally {
                    $Config->setSection($Project->getName(), $previous);
                    $Project->refresh();
                }
                $data = $document->getElementsByTagName('button')->item(0)->getAttribute('data-items');
                $entries = array_column(json_decode($data, true, flags: JSON_THROW_ON_ERROR), 'href', 'id');
                self::assertSame(in_array($saved, ['', '["user.data"]'], true) ? $profileUrl : null, $entries['user.data'] ?? null);
                self::assertSame($address, isset($entries['user.address']));
                self::assertArrayNotHasKey('user.toprofile', $entries);
                if ($address) {
                    self::assertSame(rtrim($profileUrl, '/') . '/user/address', $entries['user.address']);
                }
            }
            $accountItems = AccountMenu::getItems($Project, 0);
            self::assertContains('user.toprofile', array_column(AccountMenu::getItems($Project, 0, profileBar: true), 'id'));
            $this->setPackageConfig('profileBar', 'showToProfile', 0);
            self::assertSame($accountItems, AccountMenu::getItems($Project, 0));
            $profileItems = AccountMenu::getItems($Project, 0, profileBar: true);
            self::assertNotContains('user.toprofile', array_column($profileItems, 'id'));
            self::assertSame($allowed, in_array('user.data', array_column($profileItems, 'id'), true));
        }
    }

    public function testAccountIncludesPublishedCustomLinksAndCallbacks(): void
    {
        if (!class_exists(QUI\Menu\Independent\Handler::class)) {
            self::markTestSkipped('Independent menus require quiqqer/menu.');
        }
        $id = random_int(700000000, 799999999);
        $entry = static fn (string $title, string $url, string $click): array => [
            'type' => QUI\Menu\Independent\Items\Custom::class,
            'identifier' => $title,
            'title' => $title,
            'icon' => 'fa fa-comment',
            'data' => ['status' => 1, 'url' => $url, 'click' => $click]
        ];
        self::getConnection()->insert(QUI\Menu\Independent\Handler::table(), [
            'id' => $id,
            'title' => '{}',
            'workingTitle' => '{}',
            'data' => json_encode(['children' => [
                $entry('Dashboard', '/dashboard', ''),
                $entry('Hilfe erhalten', '', 'SupportChat.open()'),
                array_replace_recursive($entry('Inaktiver Eintrag', '/inactive', ''), ['data' => ['status' => 0]]),
                $entry('Leerer Eintrag', '', '')
            ]], JSON_THROW_ON_ERROR)
        ]);
        self::replaceSessionUser($this->createUser(true));
        $document = new \DOMDocument();
        $document->loadHTML((new UserIcon(['menuId' => $id]))->getBody(), LIBXML_NOERROR);
        $data = $document->getElementsByTagName('button')->item(0)->getAttribute('data-items');
        $items = json_decode($data, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['Dashboard', 'Hilfe erhalten'], array_column(array_slice($items, 0, -1), 'label'));
        self::assertSame('logout', $items[2]['action']);
        self::assertCount(3, $items);
        self::assertSame('/dashboard', $items[0]['href']);
        self::assertSame('SupportChat.open', $items[1]['callback']);
        self::assertSame('fa fa-comment', $items[1]['icon']);
        self::assertArrayNotHasKey('href', $items[1]);

        require dirname(__DIR__, 2) . '/ajax/frontend/account/getView.php';
        $endpoint = QUI::getAjax()->getRegisteredCallables()['package_quiqqer_frontend-users_ajax_frontend_account_getView'];
        self::assertNotContains('menuId', $endpoint['params']);

        $Project = QUI::getRewrite()->getProject();
        $Config = QUI\Projects\Manager::getConfig();
        $previous = $Config->getSection($Project->getName());
        try {
            $Config->setValue($Project->getName(), 'frontendUsers.account.menuId', $id);
            $Project->refresh();
            $params = ['project' => json_encode(['name' => $Project->getName(), 'lang' => $Project->getLang()])];
            $args = array_map(static fn ($key) => $params[$key] ?? '', $endpoint['params']);
            $document->loadHTML($endpoint['callable'](...$args), LIBXML_NOERROR);
            self::assertSame($data, $document->getElementsByTagName('button')->item(0)->getAttribute('data-items'));
        } finally {
            $Config->setSection($Project->getName(), $previous);
            $Project->refresh();
        }
    }

    public function testAuthenticatedProfileControlsRenderAgainstRealUser(): void
    {
        $User = $this->createUser(true);
        self::replaceSessionUser($User);

        $controls = [
            new ProfileBar(),
            new UserIcon(),
            new Profile(),
            new Address(),
            new ProfileAddress(),
            new UserData(),
            new ChangePassword(),
            new DeleteAccount(),
            new TwoFactorAuthentication(),
            new UserAvatar()
        ];

        foreach ($controls as $Control) {
            $body = $Control->getBody();
            self::assertIsString($body, $Control::class);
        }

        self::assertSame('Address', (new Address())->getName());
        self::assertSame('fa-address-card', (new Address())->getIcon());
    }

    public function testAnonymousRegistrationAndLoginControlsRender(): void
    {
        self::replaceSessionUser(QUI::getUsers()->getNobody());
        $_REQUEST = [];
        $_POST = [];

        $controls = [
            new FrontendLogin(),
            new Login(),
            new Registration(),
            new RegistrationSignUp(),
            new EmailControl(),
            new AuthContent()
        ];

        foreach ($controls as $Control) {
            $body = $Control->getBody();
            self::assertIsString($body, $Control::class);
        }

        self::assertIsString((new EmailControl())->renderAddress());
    }
}
