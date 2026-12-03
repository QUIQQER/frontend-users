<?php

namespace QUI\FrontendUsers\MCP;

use QUI\AI\MCP\Skill\SkillProviderInterface;
use QUI\AI\MCP\Skill\SkillRepository;

class SkillProvider implements SkillProviderInterface
{
    public function registerSkills(SkillRepository $repository): void
    {
        $repository->addFromMarkdownFile(
            dirname(__DIR__, 4) . '/skills/admin/quiqqer_frontend_users_setup_account_icon.md'
        );
    }
}
