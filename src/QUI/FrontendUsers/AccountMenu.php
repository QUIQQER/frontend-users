<?php

namespace QUI\FrontendUsers;

use QUI;
use QUI\Menu\Independent;
use QUI\Projects\Project;

class AccountMenu
{
    private const PROJECT_DEFAULTS = [
        'frontendUsers.account.registrationMode' => 'auto',
        'frontendUsers.account.registrationSites' => '',
        'frontendUsers.account.registrationPlacement' => 'dropdown',
        'frontendUsers.account.registrationStyle' => 'footer',
        'frontendUsers.account.shortcuts' => '',
        'frontendUsers.account.menuId' => ''
    ];

    /** Move the former installation-wide settings once, without replacing existing project choices. */
    public static function migrateProjectSettings(QUI\Config $PackageConfig, QUI\Config $Projects): void
    {
        $legacy = $PackageConfig->getSection('account');
        if (!is_array($legacy) || !$legacy || !empty($legacy['migratedToProjects'])) {
            return;
        }

        $targets = json_decode((string)($legacy['registrationSites'] ?? ''), true);
        $targetsByProject = [];
        foreach (is_array($targets) ? $targets : [] as $lang => $link) {
            if (!is_string($link) || !QUI\Projects\Site\Utils::isSiteLink($link)) {
                continue;
            }
            parse_str((string)parse_url($link, PHP_URL_QUERY), $params);
            if (is_string($params['project'] ?? null) && ($params['lang'] ?? null) === $lang) {
                $targetsByProject[$params['project']][$lang] = $link;
            }
        }

        $mode = self::registrationMode($legacy['registrationMode'] ?? null, $targets);
        foreach ($Projects->toArray() as $name => $config) {
            if (!isset($config['langs'])) {
                continue;
            }
            $projectTargets = $targetsByProject[$name] ?? [];
            // Full setup may seed the XML defaults before importing package events.
            $seededDefaults = !array_diff_assoc(self::PROJECT_DEFAULTS, $config);
            foreach (self::PROJECT_DEFAULTS as $key => $default) {
                if (!$seededDefaults && array_key_exists($key, $config)) {
                    continue;
                }
                $value = $legacy[substr($key, strlen('frontendUsers.account.'))] ?? $default;
                if ($key === 'frontendUsers.account.registrationMode') {
                    $value = $mode === 'manual' && $targetsByProject && !$projectTargets ? 'auto' : $mode;
                } elseif ($key === 'frontendUsers.account.registrationSites') {
                    $value = $projectTargets ? json_encode($projectTargets, JSON_THROW_ON_ERROR) : '';
                }
                $Projects->setValue($name, $key, $value);
            }
        }
        $Projects->save();
        $PackageConfig->setValue('account', 'migratedToProjects', 1);
        $PackageConfig->save();
    }

    /** @return list<array<string, string>> */
    public static function getItems(?Project $Project, int $menuId, bool $profileBar = false): array
    {
        $items = $profileBar ? [] : self::independentItems($menuId);
        if ($items) {
            return $items;
        }

        foreach (Utils::getAvailableProfileCategories($Project, $profileBar) as $category) {
            foreach ($category['items'] as $entry) {
                $items[] = [
                    'id' => $category['name'] . '.' . $entry['name'],
                    'setting' => $entry['name'],
                    'label' => $entry['title'],
                    'href' => $entry['url'],
                    'icon' => $entry['icon'] ?? ''
                ];
            }
        }
        return $items;
    }

    /** Resolve installations which already stored manual targets before modes existed. */
    public static function registrationMode(mixed $mode, mixed $sites): string
    {
        if (in_array($mode, ['auto', 'manual', 'hidden'], true)) {
            return $mode;
        }

        $targets = is_string($sites) ? json_decode($sites, true) : $sites;
        return is_array($targets) && array_filter($targets) ? 'manual' : 'auto';
    }

    public static function registrationUrl(mixed $sites, Project $Project, string $mode = 'manual'): string
    {
        if ($mode === 'auto') {
            foreach ([Handler::SITE_TYPE_REGISTRATION_SIGNUP, Handler::SITE_TYPE_REGISTRATION] as $type) {
                $candidates = $Project->getSites(['where' => ['type' => $type, 'active' => 1]]);
                if (!is_array($candidates)) {
                    continue;
                }
                $available = [];
                foreach ($candidates as $Site) {
                    if (self::guestCanVisit($Site)) {
                        $available[$Site->getId()] = $Site;
                    }
                }
                if (count($available) === 1) {
                    return reset($available)->getUrlRewritten();
                }
                if ($available) {
                    // Visit only branches that lead to a match, in each parent's own sort order.
                    $branches = [];
                    foreach ($available as $Site) {
                        foreach ($Site->getParentIdTree() as $parent) {
                            $branches[$parent] = true;
                        }
                    }
                    $pending = [1];
                    while ($pending) {
                        $id = array_pop($pending);
                        if (isset($available[$id])) {
                            return $available[$id]->getUrlRewritten();
                        }
                        if (isset($branches[$id])) {
                            unset($branches[$id]);
                            $children = $Project->get($id)->getChildrenIds();
                            if (is_array($children)) {
                                array_push($pending, ...array_reverse($children));
                            }
                        }
                    }
                }
            }
            return '';
        }

        if ($mode !== 'manual') {
            return '';
        }
        if (is_string($sites)) {
            $sites = json_decode($sites, true);
        }
        if (!is_array($sites)) {
            return '';
        }
        $link = $sites[$Project->getLang()] ?? '';
        if (!is_string($link) || $link === '') {
            return '';
        }
        try {
            $Site = QUI\Projects\Site\Utils::getSiteByLink($link);
            if (
                $Site->getProject()->getName() === $Project->getName()
                && $Site->getProject()->getLang() === $Project->getLang()
                && self::guestCanVisit($Site)
            ) {
                return $Site->getUrlRewritten();
            }
        } catch (QUI\Exception $Exception) {
            QUI\System\Log::writeDebugException($Exception);
        }
        return '';
    }

    private static function guestCanVisit(QUI\Interfaces\Projects\Site $Site): bool
    {
        return $Site->getAttribute('active') && !$Site->getAttribute('deleted')
            && $Site->hasPermission('quiqqer.projects.site.view', QUI::getUsers()->getNobody());
    }

    /** @return list<array{id: string, label: string, href?: string, callback?: string, icon?: string}> */
    private static function independentItems(int $menuId): array
    {
        if (!$menuId || !class_exists(Independent\Handler::class)) {
            return [];
        }

        $items = [];
        try {
            $Menu = Independent\Handler::getMenu($menuId);
            foreach ($Menu->getChildren() as $Entry) {
                if (
                    !($Entry instanceof Independent\Items\Site)
                    && !($Entry instanceof Independent\Items\Url)
                    && !($Entry instanceof Independent\Items\Custom)
                ) {
                    continue;
                }

                $href = trim($Entry->getUrl());
                $label = $Entry->getTitle() ?: $Entry->getName();
                if ($label === '') {
                    continue;
                }
                $item = ['id' => $Entry->getIdentifier(), 'label' => $label];
                if ($Entry instanceof Independent\Items\Custom && $Entry->getIcon()) {
                    $item['icon'] = $Entry->getIcon();
                }
                if ($href !== '') {
                    $href = self::availableMenuUrl($Entry, $href);
                    if ($href === '') {
                        continue;
                    }
                    $item['href'] = $href;
                } elseif (
                    $Entry instanceof Independent\Items\Custom && preg_match(
                        '/^([a-zA-Z_$][\w$]*(?:\.[a-zA-Z_$][\w$]*)*)(?:\(\s*(?:event\s*)?\))?;?$/D',
                        trim((string)$Entry->getClickEvent()),
                        $match
                    )
                ) {
                    $item['callback'] = $match[1];
                } else {
                    continue;
                }
                $items[] = $item;
            }
        } catch (QUI\Exception $Exception) {
            QUI\System\Log::writeDebugException($Exception);
        }
        return $items;
    }

    private static function availableMenuUrl(Independent\Items\AbstractMenuItem $Entry, string $href): string
    {
        $scheme = parse_url($href, PHP_URL_SCHEME);
        if (
            preg_match('/[[:cntrl:]]/', $href)
            || ($scheme !== null && !in_array(strtolower((string)$scheme), ['http', 'https', 'mailto', 'tel'], true))
        ) {
            return '';
        }

        if ($Entry instanceof Independent\Items\Site) {
            $Site = $Entry->getSite();
        } elseif (
            ltrim((string)parse_url($href, PHP_URL_PATH), '/') === 'index.php'
            && !parse_url($href, PHP_URL_HOST)
            && QUI\Projects\Site\Utils::isSiteLink($href)
        ) {
            try {
                $Site = QUI\Projects\Site\Utils::getSiteByLink($href);
            } catch (QUI\Exception) {
                return '';
            }
        } else {
            return $href;
        }

        if (!$Site || !$Site->getAttribute('active') || !$Site->hasPermission('quiqqer.projects.site.view')) {
            return '';
        }
        return $Site->getUrlRewritten();
    }
}
