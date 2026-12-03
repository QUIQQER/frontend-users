define('package/quiqqer/frontend-users/bin/controls/settings/AccountMenu', [
    'qui/controls/Control', 'Packages', 'Locale'
], function (Control, Packages, Locale) {
    'use strict';
    return new Class({
        Extends: Control,
        Type: 'package/quiqqer/frontend-users/bin/controls/settings/AccountMenu',
        initialize: function (options) {
            this.parent(options);
            this.addEvent('import', () => {
                const input = this.getElm();
                Packages.isInstalled('quiqqer/menu').then(installed => {
                    if (installed) {
                        require(['package/quiqqer/menu/bin/Controls/Independent/Input'], Input => {
                            new Input({}, input).create();
                        });
                        return;
                    }
                    input.hidden = true;
                    const hint = document.createElement('span');
                    hint.textContent = Locale.get('quiqqer/frontend-users', 'account.menu.unavailable');
                    input.after(hint);
                });
            });
        }
    });
});
