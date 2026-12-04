define('package/quiqqer/frontend-users/bin/controls/settings/RegistrationSites', [
    'qui/controls/Control',
    'controls/projects/Popup',
    'Locale'
], function (Control, ProjectPopup, Locale) {
    'use strict';

    return new Class({
        Extends: Control,
        Type: 'package/quiqqer/frontend-users/bin/controls/settings/RegistrationSites',

        setProject: async function (project) {
            const input = this.getElm();
            input.type = 'hidden';
            const languages = await project.getConfig(null, 'langs');
            if (!input.isConnected || this.container) {
                return;
            }
            this.container = document.createElement('div');
            this.container.className = 'field-container-field';
            const title = document.createElement('span');
            title.className = 'field-container-item';
            title.id = 'registration-sites-' + this.getId();
            title.textContent = Locale.get('quiqqer/frontend-users', 'account.registration.target');
            this.container.setAttribute('role', 'group');
            this.container.setAttribute('aria-labelledby', title.id);
            input.after(title, this.container);
            let targets;
            try {
                targets = JSON.parse(input.value);
            } catch {
                targets = null;
            }
            targets = Object.assign({}, targets);
            this.addEvent('destroy', () => this.popup?.close());

            for (const lang of languages.split(',')) {
                const row = document.createElement('div');
                row.className = 'field-container';
                const choose = document.createElement('button');
                choose.type = 'button';
                choose.className = 'field-container-field';
                const prompt = Locale.get('quiqqer/core', 'projects.project.site.input.site');
                const clear = document.createElement('button');
                clear.type = 'button';
                clear.className = 'fa fa-times';
                clear.title = Locale.get('quiqqer/core', 'projects.project.site.input.clear') + ' (' + lang + ')';
                clear.setAttribute('aria-label', clear.title);
                const render = () => {
                    choose.textContent = lang.toUpperCase() + ' · ' + (targets[lang] || prompt);
                    choose.setAttribute('aria-label', prompt + ' (' + lang + ') ' + (targets[lang] || ''));
                    clear.disabled = !targets[lang];
                };
                const change = value => {
                    targets[lang] = value;
                    input.value = JSON.stringify(targets);
                    input.dispatchEvent(new Event('change', {bubbles: true}));
                    render();
                };
                choose.addEventListener('click', () => {
                    this.popup = new ProjectPopup({
                        project: project.getName(),
                        lang,
                        langs: [lang],
                        disableProjectSelect: true,
                        events: {
                            onSubmit: (popup, selection) => {
                                if (selection.urls[0]) {
                                    change(selection.urls[0]);
                                }
                            },
                            onClose: () => choose.focus()
                        }
                    });
                    this.popup.open();
                });
                clear.addEventListener('click', () => {
                    change('');
                    choose.focus();
                });
                render();
                row.append(choose, clear);
                this.container.append(row);
            }
        }
    });
});
