/*
 * Breaking news alerts (web push).
 *
 * The button <x-theme::push-button /> is hidden until this script finds that the browser can do
 * web push. A click asks for permission, registers /sw.js and sends the subscription to
 * POST /_mv/push/subscribe; when alerts are on, a click turns them off again.
 * The public VAPID key is in the button's data-push-key.
 */
(function () {
    var buttons = document.querySelectorAll('[data-push-button]');

    if (!buttons.length || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
        return;
    }

    var key = buttons[0].getAttribute('data-push-key');

    // The VAPID key is base64url; the browser wants the raw bytes.
    function keyBytes(base64) {
        var padded = (base64 + '===='.slice((base64.length % 4) || 4)).replace(/-/g, '+').replace(/_/g, '/');
        var raw = atob(padded);
        var bytes = new Uint8Array(raw.length);

        for (var i = 0; i < raw.length; i++) {
            bytes[i] = raw.charCodeAt(i);
        }

        return bytes;
    }

    function send(path, body) {
        return fetch(path, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(body),
            credentials: 'same-origin',
        });
    }

    function show(subscribed) {
        buttons.forEach(function (button) {
            button.hidden = Notification.permission === 'denied' && !subscribed;
            button.setAttribute('aria-pressed', String(subscribed));
            button.textContent = subscribed ? button.getAttribute('data-label-off') : button.getAttribute('data-label-on');
        });
    }

    function current() {
        return navigator.serviceWorker.getRegistration('/').then(function (registration) {
            return registration ? registration.pushManager.getSubscription() : null;
        });
    }

    function subscribe() {
        return Notification.requestPermission().then(function (permission) {
            if (permission !== 'granted') {
                return null;
            }

            return navigator.serviceWorker.register('/sw.js', { scope: '/' })
                .then(function () { return navigator.serviceWorker.ready; })
                .then(function (registration) {
                    return registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyBytes(key) });
                })
                .then(function (subscription) {
                    var data = subscription.toJSON();
                    var encodings = PushManager.supportedContentEncodings || ['aesgcm'];
                    data.contentEncoding = encodings.indexOf('aes128gcm') !== -1 ? 'aes128gcm' : 'aesgcm';

                    return send('/_mv/push/subscribe', data).then(function () { return subscription; });
                });
        });
    }

    function unsubscribe(subscription) {
        return send('/_mv/push/unsubscribe', { endpoint: subscription.endpoint })
            .then(function () { return subscription.unsubscribe(); });
    }

    current().then(function (subscription) {
        show(!!subscription);

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                button.disabled = true;

                current()
                    .then(function (existing) { return existing ? unsubscribe(existing).then(function () { return null; }) : subscribe(); })
                    .then(function (result) { show(!!result); })
                    .catch(function () { show(false); })
                    .then(function () { button.disabled = false; });
            });
        });
    });
})();
