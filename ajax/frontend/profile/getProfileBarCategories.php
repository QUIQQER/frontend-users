<?php

/**
 * Get all categories that are to be shown in the profile bar
 *
 * @return array
 */

use QUI\FrontendUsers\Utils;

QUI::getAjax()->registerFunction(
    'package_quiqqer_frontend-users_ajax_frontend_profile_getProfileBarCategories',
    static fn (): array => Utils::getAvailableProfileBarCategories(),
    false
);
