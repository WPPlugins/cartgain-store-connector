(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!target || !target.closest || !target.closest('[data-cartstco-confirm]')) {
            return;
        }
        var message = window.cartstcoAdmin && window.cartstcoAdmin.confirmDisconnect
            ? window.cartstcoAdmin.confirmDisconnect
            : 'Disconnect CartGain?';
        if (!window.confirm(message)) {
            event.preventDefault();
        }
    });
}());
