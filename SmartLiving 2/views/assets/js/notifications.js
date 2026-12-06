(function () {
    'use strict';

    var bell = document.querySelector('[data-count-url]');
    var countElement = document.querySelector('[data-notification-count]');
    var status = document.querySelector('[data-notification-status]');
    if (!bell || !countElement || !status) {
        return;
    }

    var unreadCount = 0;
    var statusMessageKey = '';

    function translate(key, values) {
        return window.SmartLivingI18n
            ? window.SmartLivingI18n.translate(key, values || {})
            : key;
    }

    function renderCount(count) {
        unreadCount = count;
        countElement.textContent = count > 99 ? '99+' : String(count);
        countElement.hidden = count === 0;
        bell.setAttribute('aria-label', translate('Notifications: :count unread', { count: count }));
    }

    fetch(bell.getAttribute('data-count-url'), {
        method: 'GET',
        credentials: 'same-origin',
        headers: { 'Accept': 'application/json' }
    }).then(function (response) {
        return response.json().then(function (payload) {
            if (!response.ok) {
                throw new Error(payload.error || 'Notifications are currently unavailable. Please try again later.');
            }
            if (!Number.isSafeInteger(payload.count) || payload.count < 0) {
                throw new Error('Notifications are currently unavailable. Please try again later.');
            }
            return payload.count;
        });
    }).then(function (count) {
        statusMessageKey = '';
        status.textContent = '';
        renderCount(count);
    }).catch(function (error) {
        console.error('Unable to load notification count.', error);
        var knownMessages = [
            'You are not authorized to access these notifications.',
            'Unable to load notification count.'
        ];
        statusMessageKey = knownMessages.indexOf(error.message) !== -1
            ? error.message
            : 'Notifications are currently unavailable. Please try again later.';
        status.textContent = translate(statusMessageKey);
    });

    document.addEventListener('smartliving:localechange', function () {
        renderCount(unreadCount);
        if (statusMessageKey !== '') {
            status.textContent = translate(statusMessageKey);
        }
    });
})();
