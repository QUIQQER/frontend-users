<?php

/**
 * This file contains QUI\FrontendUsers\Controls\UserIcon
 */

namespace QUI\FrontendUsers\Controls;

use Exception;
use QUI;
use QUI\Control;
use QUI\FrontendUsers\AccountMenu;
use QUI\FrontendUsers\Handler;
use QUI\FrontendUsers\Utils;
use QUI\Projects\Media\ExternalImage;
use QUI\Projects\Media\Utils as QUIMediaUtils;

use function is_string;
use function mb_strpos;

/**
 * Class UserIcon
 *
 * @package QUI\FrontendUsers\Controls
 */
class UserIcon extends Control
{
    /** @param array<string, mixed> $attributes */
    public function __construct(array $attributes = [])
    {
        $this->setAttributes([
            'showLogout' => true
        ]);

        parent::__construct($attributes);

        $legacySize = (int)($attributes['iconWidth'] ?? $attributes['iconHeight'] ?? 0);
        if ($legacySize > 0) {
            $this->setStyle('--qui-account-trigger-size', $legacySize . 'px');
        }

        $this->setJavaScriptControl('package/quiqqer/frontend-users/bin/frontend/controls/UserIcon');
        $this->addCSSClass('quiqqer-frontendUsers-userIcon');
        $this->addCSSFile(dirname(__DIR__, 4) . '/bin/frontend/controls/UserIcon.css');
    }

    /**
     * Return the control body
     *
     * @return string
     * @throws QUI\Exception
     */
    public function getBody(): string
    {
        $attributes = $this->getAttributes();
        if (array_key_exists('User', $attributes) && !($attributes['User'] instanceof QUI\Interfaces\Users\User)) {
            return '';
        }

        $User = QUI::getUserBySession();
        $authenticated = !($User instanceof QUI\Users\Nobody) && QUI::getUsers()->isAuth($User);
        $Project = $this->getAttribute('Project') ?: QUI::getRewrite()->getProject();
        $Engine = QUI::getTemplateManager()->getEngine();
        $items = [];
        $profileUrl = '';
        $registrationUrl = '';
        $placement = $attributes['registrationPlacement'] ?? ($Project?->getConfig('frontendUsers.account.registrationPlacement') ?: 'dropdown');
        if ($authenticated) {
            $menuId = $attributes['menuId'] ?? $Project?->getConfig('frontendUsers.account.menuId');
            $items = AccountMenu::getItems($Project, (int)$menuId, (bool)$this->getAttribute('profileBar'));
            if ($this->getAttribute('showLogout')) {
                $items[] = [
                    'id' => 'logout',
                    'action' => 'logout',
                    'state' => 'danger',
                    'label' => QUI::getLocale()->get('quiqqer/core', 'logout'),
                    'icon' => 'fa fa-sign-out'
                ];
            }
            $ProfileSite = Handler::getInstance()->getProfileSite($Project);
            if ($ProfileSite && $ProfileSite->getAttribute('active') && $ProfileSite->hasPermission('quiqqer.projects.site.view')) {
                $profileUrl = $ProfileSite->getUrlRewritten();
            }
        } elseif ($Project) {
            $sites = $attributes['registrationSites'] ?? $Project->getConfig('frontendUsers.account.registrationSites');
            $mode = $attributes['registrationMode'] ?? $Project->getConfig('frontendUsers.account.registrationMode');
            if (isset($attributes['registrationSites']) && !isset($attributes['registrationMode'])) {
                $mode = 'manual';
            }
            $registrationUrl = AccountMenu::registrationUrl($sites, $Project, AccountMenu::registrationMode($mode, $sites));
        }

        $Engine->assign([
            'authenticated' => $authenticated,
            'accountEmail' => $User->getAttribute('email'),
            'menuClass' => $this->getAttribute('menuClass'),
            'guestMenu' => $registrationUrl !== '' && $placement !== 'dialog',
            'registrationStyle' => $attributes['registrationStyle'] ?? ($Project?->getConfig('frontendUsers.account.registrationStyle') ?: 'footer'),
            'accountName' => $User->getName() ?: $User->getUsername(),
            'items' => json_encode($items, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE),
            'registrationUrl' => $registrationUrl,
            'profileUrl' => $profileUrl,
            'avatarImageUrl' => '',
            'avatarImageIcon' => '',
            'firstLetter' => ''
        ]);
        if (!$authenticated) {
            $config = $Project?->getConfig() ?? [];
            $Engine->assign('loginHeaderCentered', (bool)($config['frontendUsers.account.loginHeaderCentered'] ?? true));
            $Engine->assign('loginLogoMaxHeight', (int)($config['frontendUsers.account.loginLogoMaxHeight'] ?? 0));
            foreach (['loginTitle', 'loginIntro'] as $field) {
                $values = json_decode((string)($config['frontendUsers.account.' . $field] ?? ''), true);
                $text = $values[$Project?->getLang()] ?? null;
                $Engine->assign($field, is_string($text) ? trim($text) : '');
            }
            return $Engine->fetch(__DIR__ . '/UserIcon.html');
        }

        $names = array_filter([
            trim((string)$User->getAttribute('firstname')),
            trim((string)$User->getAttribute('lastname'))
        ], static fn (string $name): bool => $name !== '') ?: [$User->getUsername()];
        $initials = '';
        foreach ($names as $name) {
            preg_match('/^\X/u', $name, $first);
            $initials .= mb_convert_case($first[0] ?? '', MB_CASE_UPPER_SIMPLE, 'UTF-8');
        }
        $Engine->assign('firstLetter', $initials);

        $settings = Handler::getInstance()->getUserProfileSettings();
        $email = $User->getAttribute('email');
        $avatar = $User->getAttribute('avatar');
        if ($User->getAttribute('quiqqer.frontendUsers.useGravatarIcon') && $settings['useGravatar'] && $email) {
            $Image = new ExternalImage(Utils::getGravatarUrl($email, 200));
            $Engine->assign('avatarImageUrl', $Image->getSizeCacheUrl());
        } elseif ($avatar || $this->getAttribute('profileBar')) {
            try {
                $Image = $avatar ? QUIMediaUtils::getImageByUrl($avatar) : $this->getDefaultAvatarImage();
                if ($Image instanceof QUI\Projects\Media\Image) {
                    $url = $Image->getSizeCacheUrl(200, 200);
                    if ($Image->hasViewPermissionSet()) {
                        $url = URL_DIR . $Image->getUrl() . '&maxwidth=200&maxheight=200';
                    }
                    $Engine->assign('avatarImageUrl', $url);
                } elseif (is_string($Image)) {
                    $Engine->assign('avatarImageIcon', $Image);
                }
            } catch (QUI\Exception $Exception) {
                QUI\System\Log::writeDebugException($Exception);
            }
        }

        return $Engine->fetch(__DIR__ . '/UserIcon.html');
    }

    /**
     * Get default avatar image
     *
     * @return false|QUI\Projects\Media\Image|string
     */
    protected function getDefaultAvatarImage(): QUI\Projects\Media\Image | bool | string
    {
        $Conf = QUI\FrontendUsers\Handler::getPackageConfig();

        try {
            $defaultAvatarImage = $Conf->get('profileBar', 'defaultAvatar');
        } catch (Exception $Exception) {
            QUI\System\Log::writeException($Exception);
            return false;
        }

        if (empty($defaultAvatarImage)) {
            return false;
        }

        // Check if icon
        if (mb_strpos($defaultAvatarImage, 'image.php') === false) {
            return $defaultAvatarImage;
        }

        try {
            return QUIMediaUtils::getImageByUrl($defaultAvatarImage);
        } catch (Exception $Exception) {
            QUI\System\Log::writeException($Exception);
            return false;
        }
    }
}
