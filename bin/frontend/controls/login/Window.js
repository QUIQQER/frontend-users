/**
 * @module package/quiqqer/frontend-users/bin/frontend/controls/login/Window
 */
define('package/quiqqer/frontend-users/bin/frontend/controls/login/Window', [

    'qui/QUI',
    'qui/controls/windows/Popup',
    'package/quiqqer/frontend-users/bin/frontend/controls/login/Login',
    'Locale',
    'Ajax',

    'css!package/quiqqer/frontend-users/bin/frontend/controls/login/Window.css'

], function (QUI, QUIPopup, Login, QUILocale, QUIAjax) {
    "use strict";

    return new Class({

        Extends: QUIPopup,
        Type: 'package/quiqqer/frontend-users/bin/frontend/controls/login/Window',

        Binds: [
            '$onOpen'
        ],

        options: {
            maxHeight: 640,
            maxWidth: 500,
            buttons: false,
            logo: false,
            loginHeaderCentered: true,
            reload: true,

            ownRedirectOnLogin: false, // redirect function

            'show-registration-link': false
        },

        initialize: function (options) {
            this.parent(options);

            this.$Login = null;

            this.addEvents({
                onOpenBegin: () => {
                    if (this.getAttribute('accountDialog')) {
                        this.setAttribute('autoResizeShrinkTolerance', 50);
                        this.getElm().classList.add('quiqqer-account-dialog', 'quiqqer-account-dialog--switching');
                        const content = this.getContent();
                        content.toggleAttribute('data-account-logo', !!this.getAttribute('logo'));
                        const logoMaxHeight = Number(this.getAttribute('loginLogoMaxHeight'));
                        if (Number.isInteger(logoMaxHeight) && logoMaxHeight > 0) {
                            content.style.setProperty('--qui-account-dialog-logo-max-height', logoMaxHeight + 'px');
                        } else {
                            content.style.removeProperty('--qui-account-dialog-logo-max-height');
                        }
                        content.dataset.accountOpening = this.getAttribute('registrationUrl')
                            ? (this.getAttribute('registrationStyle') === 'button' ? 'button' : 'footer')
                            : 'form';
                    }
                },
                onOpen: this.$onOpen
            });

            if (this.getAttribute('logo') === false) {
                this.setAttribute('logo', window.QUIQQER_PROJECT.logo);
            }
        },

        /**
         * event: on open
         */
        $onOpen: function () {
            var self = this,
                Content = this.getContent();

            this.Loader.show();
            const accountDialog = this.getAttribute('accountDialog');
            const finishAccountOpening = accountDialog ? this.$handleAccountViewChanges(Content) : null;
            const translate = key => QUILocale.get('quiqqer/frontend-users', 'account.' + key);

            this.getElm().addClass('quiqqer-frontendUsers-loginWindow');

            new Element('button', {
                'class': 'quiqqer-frontendUsers-loginWindow-close',
                type: 'button',
                'aria-label': this.getAttribute('closeButtonText'),
                html: '<span class="fa fa-close" aria-hidden="true"></span>',
                events: {
                    click: this.cancel.bind(this)
                }
            }).inject(Content);

            if (this.getAttribute('message')) {
                new Element('div', {
                    'class': 'quiqqer-frontendUsers-loginWindow-message message-attention',
                    html: this.getAttribute('message')
                }).inject(Content);
            }

            const header = accountDialog ? document.createElement('header') : Content;
            if (accountDialog) {
                header.className = 'quiqqer-account-dialog__header';
                header.classList.toggle('quiqqer-account-dialog__header--centered', !!this.getAttribute('loginHeaderCentered'));
                Content.append(header);
            }

            if (this.getAttribute('logo')) {
                new Element('img', {
                    'class': 'quiqqer-frontendUsers-loginWindow-logo',
                    alt: '',
                    src: this.getAttribute('logo')
                }).inject(header);
            }

            if (accountDialog) {
                const heading = document.createElement('h2');
                heading.textContent = this.getAttribute('loginTitle') || translate('loginTitle');
                heading.id = 'account-login-' + this.getId();
                const intro = document.createElement('p');
                intro.className = 'quiqqer-account-dialog__intro text-muted';
                intro.textContent = this.getAttribute('loginIntro') || translate('loginIntro');
                header.append(heading, intro);
                this.getElm().setAttribute('aria-labelledby', heading.id);
            }

            var Prom = window.Promise.resolve(this.getAttribute('registrationUrl'));

            if (this.getAttribute('show-registration-link')) {
                Prom = new window.Promise(function (resolve) {
                    QUIAjax.get('package_quiqqer_frontend-users_ajax_frontend_registrars_getRegistrationLink', resolve, {
                        'package': 'quiqqer/frontend-users'
                    });
                });
            }

            Prom.then(function (registrationLink) {
                self.$Login = new Login({
                    showLoader: false,
                    reload: self.getAttribute('reload'),
                    ownRedirectOnLogin: self.getAttribute('ownRedirectOnLogin'),
                    onSuccess: function () {
                        self.close();
                        self.fireEvent('success', [self]);
                    },
                    events: {
                        onAuthBegin: function () {
                            self.Loader.show();
                        },
                        onAuthNext: function () {
                            self.Loader.hide();
                        },
                        onLoad: function () {
                            finishAccountOpening?.();
                            self.Loader.hide();
                            self.fireEvent('load', [self]);
                        },
                        onLoginCheckError: function () {
                            if (accountDialog) {
                                finishAccountOpening();
                                self.Loader.hide();
                            }
                        },
                        userLoginError: function () {
                            self.Loader.hide();
                        }
                    }
                }).inject(Content);

                if (registrationLink && accountDialog) {
                    const outlined = self.getAttribute('registrationStyle') === 'button';
                    const footer = document.createElement('div');
                    footer.className = 'quiqqer-account-dialog__registration';
                    footer.classList.toggle('quiqqer-account-dialog__registration--button', outlined);
                    const caption = document.createElement('span');
                    caption.textContent = translate(outlined ? 'newHere' : 'noAccount');
                    const link = document.createElement('a');
                    link.href = registrationLink;
                    link.textContent = translate('createAccount');
                    if (outlined) {
                        link.className = 'btn btn-primary-outline';
                    } else {
                        const arrow = document.createElement('span');
                        arrow.setAttribute('aria-hidden', 'true');
                        arrow.textContent = ' →';
                        link.append(arrow);
                    }
                    footer.append(caption, ' ', link);
                    if (outlined) {
                        const hint = document.createElement('small');
                        hint.id = 'account-registration-hint-' + self.getId();
                        hint.textContent = translate('registrationHint');
                        link.setAttribute('aria-describedby', hint.id);
                        footer.append(hint);
                    }
                    Content.append(footer);
                } else if (registrationLink) {
                    new Element('a', {
                        'class': 'quiqqer-frontendUsers-loginWindow-registration-link',
                        href: registrationLink,
                        html: QUILocale.get('quiqqer/frontend-users', 'registration.control.registration.link')
                    }).inject(Content);
                }
            });
        },

        $handleAccountViewChanges: function (content) {
            const dialog = this.getElm();
            let pending = 0;
            let frame;

            const restoreScrolling = () => {
                if (!dialog.isConnected) {
                    return;
                }

                if (this.$autoResizeAnimating || this.$autoResizeFrame != null) {
                    frame = requestAnimationFrame(restoreScrolling);
                    return;
                }

                dialog.classList.remove('quiqqer-account-dialog--switching');
            };

            const settleResize = () => {
                if (pending > 0) {
                    return;
                }
                cancelAnimationFrame(frame);
                this.$queueAutoResize();
                frame = requestAnimationFrame(restoreScrolling);
            };

            content.addEventListener('quiqqer-login-view-change', event => {
                cancelAnimationFrame(frame);
                if (event.detail.pending) {
                    pending++;
                    dialog.classList.add('quiqqer-account-dialog--switching');
                } else if (pending > 0) {
                    pending--;
                    settleResize();
                }
            });

            const finishOpening = () => {
                delete content.dataset.accountOpening;
                settleResize();
            };

            return () => {
                const logo = content.querySelector('.quiqqer-frontendUsers-loginWindow-logo');
                if (logo && !logo.complete) {
                    logo.decode().then(finishOpening, finishOpening);
                } else {
                    finishOpening();
                }
            };
        }
    });
});
