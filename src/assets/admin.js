/* Admin panel — small, dependency-free helpers. */
(function () {
    'use strict';

    /**
     * Slug helper: keeps the slug field in sync with the title until the user
     * edits it manually.
     */
    function initSlugFields() {
        document.querySelectorAll('[data-slug-source]').forEach(function (source) {
            var target = document.querySelector(source.getAttribute('data-slug-target'));
            if (!target) { return; }

            var locked = target.value.trim() !== '';

            target.addEventListener('input', function () { locked = true; });

            source.addEventListener('input', function () {
                if (locked) { return; }
                target.value = source.value
                    .trim()
                    .toLowerCase()
                    .replace(/[\u200c\u200e\u200f]/g, '-')
                    .replace(/[^\p{L}\p{Nd}]+/gu, '-')
                    .replace(/-+/g, '-')
                    .replace(/^-|-$/g, '');
            });
        });
    }

    /** Confirmation for destructive submits. */
    function initConfirms() {
        document.querySelectorAll('[data-confirm]').forEach(function (element) {
            var message = element.getAttribute('data-confirm') || 'از انجام این عملیات مطمئن هستید؟';

            if (element.tagName === 'FORM') {
                element.addEventListener('submit', function (event) {
                    if (!window.confirm(message)) {
                        event.preventDefault();
                    }
                });
            } else {
                element.addEventListener('click', function (event) {
                    if (!window.confirm(message)) {
                        event.preventDefault();
                    }
                });
            }
        });
    }

    /** Extra social / project link rows. */
    function initRepeatableRows() {
        document.querySelectorAll('[data-repeat]').forEach(function (wrapper) {
            var list = wrapper.querySelector('[data-repeat-list]');
            var template = wrapper.querySelector('template[data-repeat-template]');
            var addButton = wrapper.querySelector('[data-repeat-add]');

            if (!list || !template || !addButton) { return; }

            addButton.addEventListener('click', function () {
                var fragment = template.content.cloneNode(true);
                list.appendChild(fragment);
            });

            list.addEventListener('click', function (event) {
                var remove = event.target.closest('[data-repeat-remove]');
                if (!remove) { return; }

                var row = remove.closest('[data-repeat-row]');
                if (row) { row.remove(); }
            });
        });
    }

    /** Filter selects submit their form immediately. */
    function initAutoSubmit() {
        document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
            select.addEventListener('change', function () {
                if (select.form) { select.form.submit(); }
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initSlugFields();
        initConfirms();
        initRepeatableRows();
        initAutoSubmit();
    });
})();