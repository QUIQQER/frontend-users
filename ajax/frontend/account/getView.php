<?php

use QUI\FrontendUsers\Controls\UserIcon;

QUI::getAjax()->registerFunction(
    'package_quiqqer_frontend-users_ajax_frontend_account_getView',
    static function ($project, $registrationSites): string {
        $Icon = new UserIcon([
            'Project' => QUI\Projects\Manager::decode($project),
            'registrationSites' => $registrationSites === '' ? null : $registrationSites
        ]);

        return $Icon->getBody();
    },
    ['project', 'registrationSites']
);
