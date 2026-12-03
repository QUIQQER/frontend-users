define('package/quiqqer/frontend-users/bin/controls/settings/AccountShortcuts', [
    'qui/controls/Control',
    'Ajax',
    'Locale',
    'css!package/quiqqer/frontend-users/bin/controls/settings/AccountShortcuts.css'
], function (Control, Ajax, Locale) {
    'use strict';

    return new Class({
        Extends: Control,
        Type: 'package/quiqqer/frontend-users/bin/controls/settings/AccountShortcuts',

        initialize: function (options) {
            this.parent(options);
            this.addEvent('import', () => {
                const input = this.getElm();
                input.type = 'hidden';
                const title = document.createElement('span');
                title.className = 'field-container-item';
                title.id = 'account-shortcuts-' + this.getId();
                title.textContent = Locale.get('quiqqer/frontend-users', 'account.shortcuts');
                const group = document.createElement('div');
                group.className = 'field-container-field';
                group.setAttribute('role', 'group');
                group.setAttribute('aria-labelledby', title.id);
                const list = document.createElement('ul');
                list.className = 'frontend-users-account-shortcuts';
                group.append(list);
                input.after(title, group);

                Ajax.get('package_quiqqer_frontend-users_ajax_settings_getAccountShortcuts', entries => {
                    let stored;
                    try {
                        stored = input.value ? JSON.parse(input.value) : null;
                    } catch {
                        stored = [];
                    }
                    const selected = new Set(stored === null
                        ? entries.filter(entry => entry.default).map(entry => entry.id)
                        : Array.isArray(stored) ? stored : []);
                    for (const entry of entries) {
                        const row = document.createElement('li');
                        const label = document.createElement('label');
                        const checkbox = document.createElement('input');
                        checkbox.type = 'checkbox';
                        checkbox.checked = selected.has(entry.id);
                        checkbox.addEventListener('change', () => {
                            if (checkbox.checked) {
                                selected.add(entry.id);
                            } else {
                                selected.delete(entry.id);
                            }
                            input.value = JSON.stringify([...selected]);
                            input.dispatchEvent(new Event('change', {bubbles: true}));
                        });
                        const details = document.createElement('span');
                        const source = document.createElement('small');
                        source.textContent = entry.packageTitle === entry.package
                            ? entry.package
                            : entry.packageTitle + ' · ' + entry.package;
                        details.append(entry.title, source);
                        label.append(checkbox, details);
                        row.append(label);
                        list.append(row);
                    }
                }, {'package': 'quiqqer/frontend-users'});
            });
        }
    });
});
