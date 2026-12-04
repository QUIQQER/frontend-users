define('package/quiqqer/frontend-users/bin/frontend/controls/UserIcon', [
    'qui/controls/Control',
    'qui/controls/menu/Menu',
    'Locale'
], function (Control, Menu, Locale) {
    'use strict';

    const legacyControl = Symbol('legacyControl');

    // Project custom.js exposes named functions, optionally on a namespace.
    function getCallback(path) {
        let owner = window;
        const parts = path.split('.');
        for (const [index, name] of parts.entries()) {
            if (!owner || ['constructor', 'prototype', '__proto__'].includes(name) || !Object.hasOwn(owner, name)) {
                return null;
            }
            const value = owner[name];
            if (index === parts.length - 1) {
                return typeof value === 'function' ? value.bind(owner) : null;
            }
            owner = value;
        }
        return null;
    }

    return new Class({
        Extends: Control,
        Type: 'package/quiqqer/frontend-users/bin/frontend/controls/UserIcon',

        options: {
            menuPosition: 'bottom',
            showlogout: true
        },

        initialize: function (options) {
            this.parent(options);
            this.addEvents({
                onImport: () => this.connect(),
                onInject: () => this.loadView(),
                onDestroy: () => {
                    this.disposed = true;
                    this.listeners?.abort();
                    this.legacyItems?.forEach(item => item.destroy());
                    this.menu?.destroy();
                }
            });
        },

        // A server-rendered icon can be ready before an existing template subscribes.
        addEvent: function (type, listener, internal) {
            const result = this.parent(type, listener, internal);
            if (this.ready && (type === 'load' || type === 'onLoad')) {
                listener.call(this, this);
            }
            return result;
        },

        // A JS-only injection has no server-rendered trigger to import.
        loadView: function () {
            const root = this.getElm();
            if (root.querySelector('[data-name="account"]')) {
                this.connect();
                return;
            }
            if (this.loading) { return; }
            this.loading = true;
            root.classList.add('quiqqer-frontendUsers-userIcon');
            require(['Ajax', 'css!package/quiqqer/frontend-users/bin/frontend/controls/UserIcon.css'], Ajax => {
                if (this.disposed) { return; }
                const sites = this.getAttribute('registrationSites') || '';
                Ajax.get('package_quiqqer_frontend-users_ajax_frontend_account_getView', html => {
                    this.loading = false;
                    if (this.disposed) { return; }
                    root.innerHTML = html;
                    this.connect();
                }, {
                    'package': 'quiqqer/frontend-users',
                    project: JSON.stringify(window.QUIQQER_PROJECT),
                    registrationSites: typeof sites === 'string' ? sites : JSON.stringify(sites),
                    onError: () => { this.loading = false; }
                });
            }, () => { this.loading = false; });
        },

        connect: function () {
            const button = this.getElm().querySelector('[data-name="account"]');
            if (!button || this.button === button) { return; }
            this.button = button;
            this.listeners = new AbortController();
            const restore = () => button.focus({preventScroll: true});
            const menuOptions = {
                label: button.getAttribute('aria-label'),
                menuClass: ['quiqqer-account-menu', button.dataset.menuClass || this.getAttribute('menuClass')]
                    .filter(Boolean).join(' '),
                placement: this.getAttribute('menuPosition')
            };
            if (!button.dataset.items) {
                const dropdown = button.getAttribute('aria-haspopup') === 'menu';
                const openLogin = () => {
                    if (this.loginOpen) { return; }
                    this.loginOpen = true;
                    require(['package/quiqqer/frontend-users/bin/frontend/controls/login/Window'], Login => {
                        if (!button.isConnected) { this.loginOpen = false; return; }
                        new Login({
                            accountDialog: true,
                            loginHeaderCentered: button.hasAttribute('data-login-header-centered'),
                            loginLogoMaxHeight: button.dataset.loginLogoMaxHeight,
                            loginTitle: button.dataset.loginTitle,
                            loginIntro: button.dataset.loginIntro,
                            autoresize: true,
                            titleCloseButton: false,
                            resizable: false,
                            maxHeight: false,
                            maxWidth: 420,
                            closeButtonText: Locale.get('quiqqer/core', 'close'),
                            registrationUrl: dropdown ? '' : button.dataset.registrationUrl,
                            registrationStyle: button.dataset.registrationStyle,
                            events: {
                                onSuccess: () => window.location.reload(),
                                onClose: () => { this.loginOpen = false; restore(); }
                            }
                        }).open();
                    }, () => { this.loginOpen = false; restore(); });
                };
                if (dropdown) {
                    const translate = key => Locale.get('quiqqer/frontend-users', 'account.' + key);
                    this.menu = new Menu(menuOptions);
                    this.menu.addItem({
                        label: translate('signIn'),
                        className: 'btn btn-primary quiqqer-account__login',
                        opensDialog: true,
                        onSelect: openLogin
                    });
                    this.menu.addItem({
                        label: translate('register'),
                        companion: translate('noAccount'),
                        className: 'quiqqer-account__register qui-popover__text-link',
                        href: button.dataset.registrationUrl
                    });
                    this.menu.bind(button);
                } else {
                    button.addEventListener('click', openLogin, {signal: this.listeners.signal});
                }
                return;
            }

            const definitions = JSON.parse(button.dataset.items);
            const logout = definitions.find(item => item.action === 'logout');
            this.menu = new Menu({
                ...menuOptions,
                header: this.getElm().querySelector('template[data-name="account-header"]'),
                onBeforeOpen: items => {
                    for (const item of items.entries) {
                        if (item[legacyControl]) {
                            item.disabled = !!item[legacyControl].isDisabled?.();
                        }
                        if (item.callback) {
                            const callback = getCallback(item.callback);
                            item.disabled = !callback;
                            item.onSelect = (_item, event) => callback?.(event);
                        }
                    }
                    button.dispatchEvent(new CustomEvent('quiqqer-account-menu', {bubbles: true, detail: items}));
                    for (const item of items.entries) {
                        if (item.id === 'logout') { item.hidden = true; }
                    }
                    if (!logout || !this.getAttribute('showlogout')) { return; }
                    items.addSeparator();
                    items.addItem({
                        ...logout,
                        opensDialog: true,
                        onSelect: () => require(['controls/users/LogoutWindow'], Logout => {
                            if (button.isConnected) { new Logout({events: {onClose: restore}}).open(); }
                        })
                    });
                }
            });
            for (const item of definitions) {
                if (item === logout) { continue; }
                if (item.setting) {
                    item.onSelect = () => this.fireEvent('select', [item.setting, this]);
                }
                this.menu.addItem(item);
            }

            // Older templates append contextmenu controls during UserIcon's load event.
            this.legacyItems = [];
            this.$Menu = this.menu;
            this.$Menu.appendChild = child => {
                this.legacyItems.push(child);
                if (child.getType() === 'qui/controls/contextmenu/Separator') {
                    this.menu.addSeparator();
                } else {
                    this.menu.addItem({
                        [legacyControl]: child,
                        label: child.getAttribute('text'),
                        icon: child.getAttribute('icon'),
                        onSelect: (_item, event) => {
                            if (!child.isDisabled?.()) {
                                child.fireEvent('click', [child, event]);
                            }
                        }
                    });
                }
                return this.menu;
            };
            this.menu.addEvent('open', () => this.fireEvent('menuShow', [this, this.menu.getElm()]));
            this.menu.bind(button);
            this.ready = true;
            this.fireEvent('load', [this]);
        }
    });
});
