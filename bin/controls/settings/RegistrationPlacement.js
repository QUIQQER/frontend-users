/** Apply the placement dependency only while its own controlling mode is visible. */
define('package/quiqqer/frontend-users/bin/controls/settings/RegistrationPlacement', [
    'package/quiqqer/core/bin/QUI/controls/settings/Dependency'
], function (Dependency) {
    'use strict';

    return new Class({
        Extends: Dependency,

        $onImport: function () {
            const field = this.getElm();
            this.mode = field.closest('form, table')?.querySelector('[name="frontendUsers.account.registrationMode"]');
            this.mode?.addEventListener('change', this.$applyState);
            this.addEvent('destroy', () => this.mode?.removeEventListener('change', this.$applyState));
            this.parent();
        },

        $applyState: function () {
            this.parent();
            if (this.mode?.value === 'hidden') {
                this.$Fields.forEach(field => {
                    const row = field.closest('[data-dependency-row], tr') || field;
                    row.style.display = 'none';
                });
            }
        }
    });
});
