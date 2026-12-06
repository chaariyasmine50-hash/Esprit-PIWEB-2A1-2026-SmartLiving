(function () {
    'use strict';

    var config = document.querySelector('[data-i18n-config]');
    var activeCatalog = {};
    if (config) {
        try {
            activeCatalog = JSON.parse(config.getAttribute('data-i18n-config') || '{}');
        } catch (error) {
            activeCatalog = {};
        }
    }

    function translateValue(template, values) {
        return template.replace(/:([a-zA-Z0-9_]+)/g, function (match, name) {
            return Object.prototype.hasOwnProperty.call(values, name)
                ? String(values[name])
                : match;
        });
    }

    window.SmartLivingI18n = {
        translate: function (key, values) {
            var template = Object.prototype.hasOwnProperty.call(activeCatalog, key)
                ? activeCatalog[key]
                : key;
            return translateValue(template, values || {});
        },
        locale: function () {
            return document.documentElement.lang || 'en';
        }
    };

    var localeSelect = document.querySelector('[data-language-switcher]');
    var status = document.querySelector('[data-language-status]');
    if (!localeSelect) {
        return;
    }

    function updateAttribute(element, attribute, dataName, catalog) {
        var key = element.getAttribute(dataName);
        if (key !== null && Object.prototype.hasOwnProperty.call(catalog, key)) {
            var values = {};
            try {
                values = JSON.parse(element.getAttribute('data-i18n-values') || '{}');
            } catch (error) {
                values = {};
            }
            element.setAttribute(attribute, translateValue(catalog[key], values));
        }
    }

    function applyCatalog(result) {
        var catalog = result.catalog;
        activeCatalog = catalog;
        document.querySelectorAll('[data-i18n-key]').forEach(function (element) {
            var key = element.getAttribute('data-i18n-key');
            if (!Object.prototype.hasOwnProperty.call(catalog, key)) {
                return;
            }

            var values = {};
            try {
                values = JSON.parse(element.getAttribute('data-i18n-values') || '{}');
            } catch (error) {
                values = {};
            }
            element.textContent = translateValue(catalog[key], values);
        });

        document.querySelectorAll('[data-i18n-placeholder], [data-i18n-title], [data-i18n-aria-label], [data-i18n-alt], [data-i18n-confirm], [data-i18n-value]')
            .forEach(function (element) {
                updateAttribute(element, 'placeholder', 'data-i18n-placeholder', catalog);
                updateAttribute(element, 'title', 'data-i18n-title', catalog);
                updateAttribute(element, 'aria-label', 'data-i18n-aria-label', catalog);
                updateAttribute(element, 'alt', 'data-i18n-alt', catalog);
                updateAttribute(element, 'data-confirm', 'data-i18n-confirm', catalog);
                var valueKey = element.getAttribute('data-i18n-value');
                if (valueKey !== null && Object.prototype.hasOwnProperty.call(catalog, valueKey)) {
                    element.value = catalog[valueKey];
                }
            });

        var title = document.querySelector('title[data-i18n-key]');
        if (title && Object.prototype.hasOwnProperty.call(catalog, title.getAttribute('data-i18n-key'))) {
            var titleText = translateValue(catalog[title.getAttribute('data-i18n-key')], {});
            var titleSuffix = title.getAttribute('data-i18n-suffix');
            document.title = titleSuffix && Object.prototype.hasOwnProperty.call(catalog, titleSuffix)
                ? titleText + ' · ' + catalog[titleSuffix]
                : titleText;
        }

        document.documentElement.lang = result.locale;
        document.documentElement.dir = result.direction;
        document.querySelectorAll('[data-language-switcher]').forEach(function (select) {
            select.value = result.locale;
        });
        document.dispatchEvent(new CustomEvent('smartliving:localechange', {
            detail: { locale: result.locale, catalog: catalog }
        }));
    }

    var csrfToken = localeSelect.getAttribute('data-csrf-token') || '';
    var switchUrl = localeSelect.getAttribute('data-switch-url') || 'index.php?action=set_language';
    localeSelect.addEventListener('change', function () {
        var requestedLocale = localeSelect.value;
        var previousLocale = document.documentElement.lang;
        localeSelect.disabled = true;
        if (status) {
            status.textContent = '';
        }

        fetch(switchUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
            },
            body: new URLSearchParams({
                ajax: '1',
                csrf_token: csrfToken,
                locale: requestedLocale
            })
        }).then(function (response) {
            return response.json().then(function (payload) {
                if (!response.ok) {
                    throw new Error(payload.error || 'Language switch failed.');
                }
                return payload;
            });
        }).then(function (result) {
            applyCatalog(result);
        }).catch(function () {
            localeSelect.value = previousLocale;
            if (status) {
                status.textContent = window.SmartLivingI18n.translate('The language could not be changed. Please try again.');
            }
        }).finally(function () {
            localeSelect.disabled = false;
        });
    });
})();
