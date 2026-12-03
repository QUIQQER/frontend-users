<?php

use QUI\FrontendUsers\Utils;

QUI::getAjax()->registerFunction(
    'package_quiqqer_frontend-users_ajax_settings_getAccountShortcuts',
    static function (): array {
        $options = [];
        $packageTitles = [];
        $categories = Utils::loadTranslationForCategories(Utils::getAccountShortcutCategories());
        foreach ($categories as $category) {
            foreach ($category['items'] as $item) {
                $package = $item['package'];
                $packageTitles[$package] ??= QUI::getPackage($package)->getTitle();
                $options[] = [
                    'id' => $category['name'] . '.' . $item['name'],
                    'title' => $item['title'],
                    'package' => $package,
                    'packageTitle' => $packageTitles[$package],
                    'default' => $item['accountshortcut'] === 'default'
                ];
            }
        }
        return $options;
    },
    [],
    'Permission::checkAdminUser'
);
