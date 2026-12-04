<?php

namespace QUI\FrontendUsers\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QUI\AI\MCP\Skill\SkillRepository;
use QUI\FrontendUsers\MCP\SkillProvider;

class AccountIconSkillTest extends TestCase
{
    public function testDeclaredProviderOffersAccountSetupToProjectAdministrators(): void
    {
        $manifest = simplexml_load_file(dirname(__DIR__, 2) . '/package.xml');
        self::assertNotFalse($manifest);
        $provider = ltrim((string)$manifest->package->provider->mcpSkill['src'], '\\');
        self::assertSame(SkillProvider::class, $provider);

        if (!class_exists(SkillRepository::class)) {
            self::markTestSkipped('Skill discovery requires the optional quiqqer/ai-mcp package.');
        }

        $repository = new SkillRepository();
        (new $provider())->registerSkills($repository);
        $name = 'quiqqer_frontend_users_setup_account_icon';
        self::assertContains($name, array_column($repository->toListArray('admin'), 'name'));
        self::assertNotEmpty($repository->get($name)?->getContent());
    }
}
