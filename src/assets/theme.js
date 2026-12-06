/* Theme switcher + mobile navigation — no inline handlers, CSP friendly. */
(function () {
    'use strict';

    var STORAGE_KEY = 'weblog-theme';
    var COOKIE_NAME = 'theme';
    var DEFAULT_THEME = 'emerald-dark';
    var KNOWN_THEMES = ['emerald-dark', 'emerald-white'];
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

        var current = root.getAttribute('data-theme');

        // Never leave the page without a known theme: fall back to the server
        // default (emerald-dark) if the stored/cookie value is unknown.
        if (!current || KNOWN_THEMES.indexOf(current) === -1) {
            applyTheme(root.getAttribute('data-theme-default') || DEFAULT_THEME);
            current = root.getAttribute('data-theme');
        }

        if (stored && stored !== current && KNOWN_THEMES.indexOf(stored) !== -1) {
            applyTheme(stored);
            setCookie(COOKIE_NAME, stored);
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

        nav.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            });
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

    function initReveal() {
        if (!('IntersectionObserver' in window)) {
            return;
        }

        if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        var selectors = [
            '.hero-quote-card',
            '.hero-metric',
            '.service-card',
            '.skill-card',
            '.timeline-item',
            '.why-band',
            '.section-head',
            '.card',
            '.empty-state',
            '.contact-band',
            '.article-head',
            '.article-cover',
            '.article-lead'
        ];

        var targets = Array.prototype.slice.call(document.querySelectorAll(selectors.join(',')));

        if (targets.length === 0) {
            return;
        }

        var vh = window.innerHeight || document.documentElement.clientHeight || 800;

        targets.forEach(function (el) {
            el.setAttribute('data-reveal', '');
            var rect = el.getBoundingClientRect();

            if (rect.top < vh * 0.96 && rect.bottom > 0) {
                el.classList.add('is-visible');
            }
        });

        root.classList.add('has-reveal');

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                var el = entry.target;

                if (entry.isIntersecting) {
                    el.classList.add('is-visible');
                    return;
                }

                var currentVh = window.innerHeight || document.documentElement.clientHeight || 800;
                var rect = entry.boundingClientRect;

                // Reset only when cleanly scrolled past so scrolling back up/down replays smoothly
                if (rect.top > currentVh + 30) {
                    el.setAttribute('data-reveal-dir', 'down');
                    el.classList.remove('is-visible');
                } else if (rect.bottom < -30) {
                    el.setAttribute('data-reveal-dir', 'up');
                    el.classList.remove('is-visible');
                }
            });
        }, {
            threshold: 0.05,
            rootMargin: '40px 0px 40px 0px'
        });

        targets.forEach(function (el) {
            observer.observe(el);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initThemes();
            initNav();
            initDetails();
            initReveal();
        });
    } else {
        initThemes();
        initNav();
        initDetails();
        initReveal();
    }
})();