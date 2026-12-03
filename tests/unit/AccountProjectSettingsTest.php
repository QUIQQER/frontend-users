<?php

namespace QUI\FrontendUsers\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QUI\Config;
use QUI\FrontendUsers\AccountMenu;

class AccountProjectSettingsTest extends TestCase
{
    public function testMigrationSeparatesSiteTargetsAndPreservesExplicitProjectValues(): void
    {
        $legacyFile = tempnam(sys_get_temp_dir(), 'account-legacy-');
        $projectFile = tempnam(sys_get_temp_dir(), 'account-projects-');
        try {
            $Legacy = new Config($legacyFile);
            $Projects = new Config($projectFile);
            $german = 'index.php?id=17&project=shop&lang=de';
            $english = 'index.php?id=12&project=portal&lang=en';
            $Legacy->setSection('account', [
                'registrationSites' => json_encode(['de' => $german, 'en' => $english]),
                'shortcuts' => '[]',
                'menuId' => '33'
            ]);
            $Projects->setSection('shop', [
                'langs' => 'de,en',
                'frontendUsers.account.registrationMode' => 'auto',
                'frontendUsers.account.registrationPlacement' => 'dropdown',
                'frontendUsers.account.registrationStyle' => 'footer',
                'frontendUsers.account.registrationSites' => '',
                'frontendUsers.account.shortcuts' => '',
                'frontendUsers.account.menuId' => ''
            ]);
            $Projects->setSection('portal', ['langs' => 'de,en', 'frontendUsers.account.menuId' => '']);
            $Projects->setSection('other', ['langs' => 'de']);

            AccountMenu::migrateProjectSettings($Legacy, $Projects);
            $Projects->reload();
            self::assertSame(['de' => $german], json_decode($Projects->get('shop', 'frontendUsers.account.registrationSites'), true));
            self::assertSame(['en' => $english], json_decode($Projects->get('portal', 'frontendUsers.account.registrationSites'), true));
            self::assertSame('manual', $Projects->get('shop', 'frontendUsers.account.registrationMode'));
            self::assertSame('auto', $Projects->get('other', 'frontendUsers.account.registrationMode'));
            self::assertSame('[]', $Projects->get('other', 'frontendUsers.account.shortcuts'));
            self::assertSame('', $Projects->get('portal', 'frontendUsers.account.menuId'));
            self::assertSame('33', $Projects->get('shop', 'frontendUsers.account.menuId'));

            $Projects->setSection('newProject', ['langs' => 'de']);
            $Legacy->reload();
            AccountMenu::migrateProjectSettings($Legacy, $Projects);
            self::assertFalse($Projects->get('newProject', 'frontendUsers.account.menuId'));
        } finally {
            unlink($legacyFile);
            unlink($projectFile);
        }
    }
}
