/* Theme switcher + mobile navigation — no inline handlers, CSP friendly. */
(function () {
    'use strict';

    var STORAGE_KEY = 'weblog-theme';
    var COOKIE_NAME = 'theme';
    var root = document.documentElement;

    function setCookie(name, value) {
        document.cookie = name + '=' + encodeURIComponent(value) +
            '; path=/; max-age=31536000; SameSite=Lax';
    }

    function applyTheme(theme) {
        root.setAttribute('data-theme', theme);

        document.querySelectorAll('[data-theme-option]').forEach(function (button) {
            button.setAttribute('aria-pressed', button.getAttribute('data-theme-option') === theme ? 'true' : 'false');
        });
    }

    function initThemes() {
        var buttons = document.querySelectorAll('[data-theme-option]');

        if (buttons.length === 0) {
            return;
        }

        // A previous choice stored in localStorage wins over a stale server render.
        var stored = null;

        try {
            stored = window.localStorage.getItem(STORAGE_KEY);
        } catch (error) {
            stored = null;
        }

        if (stored && stored !== root.getAttribute('data-theme')) {
            var known = Array.prototype.some.call(buttons, function (button) {
                return button.getAttribute('data-theme-option') === stored;
            });

            if (known) {
                applyTheme(stored);
                setCookie(COOKIE_NAME, stored);
            }
        }

        buttons.forEach(function (button) {
            button.setAttribute('aria-pressed', button.getAttribute('data-theme-option') === root.getAttribute('data-theme') ? 'true' : 'false');

            button.addEventListener('click', function () {
                var theme = button.getAttribute('data-theme-option');

                if (!theme) {
                    return;
                }

                applyTheme(theme);
                setCookie(COOKIE_NAME, theme);

                try {
                    window.localStorage.setItem(STORAGE_KEY, theme);
                } catch (error) {
                    /* storage may be blocked — the cookie still persists the choice */
                }

                var menu = button.closest('details');

                if (menu) {
                    menu.removeAttribute('open');
                }
            });
        });
    }

    function initNav() {
        var toggle = document.querySelector('[data-nav-toggle]');
        var nav = document.getElementById('site-nav');

        if (!toggle || !nav) {
            return;
        }

        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });

        document.addEventListener('click', function (event) {
            if (!nav.classList.contains('is-open')) {
                return;
            }

            if (nav.contains(event.target) || toggle.contains(event.target)) {
                return;
            }

            nav.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        });
    }

    function initDetails() {
        // Close one dropdown when another opens (keeps the header tidy).
        document.querySelectorAll('details.nav-drop, details.theme-switch').forEach(function (item) {
            item.addEventListener('toggle', function () {
                if (!item.open) {
                    return;
                }

                document.querySelectorAll('details.nav-drop, details.theme-switch').forEach(function (other) {
                    if (other !== item) {
                        other.removeAttribute('open');
                    }
                });
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initThemes();
            initNav();
            initDetails();
        });
    } else {
        initThemes();
        initNav();
        initDetails();
    }
})();