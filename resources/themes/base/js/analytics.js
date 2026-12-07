/*
 * MediaVerse analytics beacon.
 *
 * Measures how long the visitor actually reads the page (only while the tab is
 * visible and the visitor was active in the last 30 seconds) and how far they
 * scrolled, then sends it to POST /_mv/beacon when the page is hidden or left.
 * The page view id comes from <meta name="mv-page-view"> (<x-theme::analytics-beacon />).
 */
(function () {
    var meta = document.querySelector('meta[name="mv-page-view"]');
    var id = meta && meta.getAttribute('content');

    if (!id) {
        return;
    }

    var IDLE_AFTER_MS = 30000;
    var engagedMs = 0;
    var lastTick = Date.now();
    var lastActivity = Date.now();
    var maxScroll = 0;
    var lastSent = '';

    // Add the time since the last tick if the visitor was reading.
    function tick() {
        var now = Date.now();

        if (document.visibilityState === 'visible' && now - lastActivity < IDLE_AFTER_MS) {
            engagedMs += now - lastTick;
        }

        lastTick = now;
    }

    function activity() {
        tick();
        lastActivity = Date.now();
    }

    function measureScroll() {
        var doc = document.documentElement;
        var scrollable = doc.scrollHeight - window.innerHeight;
        var percent = scrollable <= 0 ? 100 : Math.round((window.scrollY / scrollable) * 100);

        maxScroll = Math.max(maxScroll, Math.min(100, Math.max(0, percent)));
    }

    function send() {
        tick();

        var data = new URLSearchParams({
            id: id,
            t: String(Math.round(engagedMs / 1000)),
            s: String(maxScroll),
            w: String(window.screen.width || ''),
            h: String(window.screen.height || '')
        });
        var body = data.toString();

        // Send only when something changed since the last beacon.
        if (body === lastSent) {
            return;
        }

        lastSent = body;

        if (navigator.sendBeacon && navigator.sendBeacon('/_mv/beacon', data)) {
            return;
        }

        fetch('/_mv/beacon', { method: 'POST', body: data, keepalive: true, credentials: 'same-origin' }).catch(function () {});
    }

    ['keydown', 'pointerdown', 'pointermove', 'touchstart', 'wheel'].forEach(function (name) {
        window.addEventListener(name, activity, { passive: true });
    });

    window.addEventListener('scroll', function () {
        activity();
        measureScroll();
    }, { passive: true });

    document.addEventListener('visibilitychange', function () {
        if (document.visibilityState === 'hidden') {
            send();
        } else {
            lastTick = Date.now();
            lastActivity = Date.now();
        }
    });

    window.addEventListener('pagehide', send);

    // Keep the counter moving while the visitor reads without touching anything.
    setInterval(tick, 5000);
    measureScroll();

    /*
     * Goals: share-button clicks and clicks on links to other websites, sent to POST /_mv/event.
     * Share buttons are recognised by their share URL (or data-copy-url / data-share), so no
     * theme markup has to change.
     */
    var SHARE_PATTERNS = [
        [/(^|\.)(x|twitter)\.com$/, /\/intent\//, 'X'],
        [/(^|\.)facebook\.com$/, /\/sharer/, 'Facebook'],
        [/(^|\.)linkedin\.com$/, /\/share/, 'LinkedIn'],
        [/^wa\.me$|(^|\.)whatsapp\.com$/, /./, 'WhatsApp'],
        [/^t\.me$/, /^\/share/, 'Telegram'],
        [/(^|\.)reddit\.com$/, /\/submit/, 'Reddit'],
        [/(^|\.)pinterest\.com$/, /\/pin\/create/, 'Pinterest']
    ];

    function sendEvent(name, target) {
        var data = new URLSearchParams({ id: id, n: name, u: target || '' });

        if (navigator.sendBeacon && navigator.sendBeacon('/_mv/event', data)) {
            return;
        }

        fetch('/_mv/event', { method: 'POST', body: data, keepalive: true, credentials: 'same-origin' }).catch(function () {});
    }

    function shareNetwork(url) {
        for (var i = 0; i < SHARE_PATTERNS.length; i++) {
            if (SHARE_PATTERNS[i][0].test(url.hostname) && SHARE_PATTERNS[i][1].test(url.pathname)) {
                return SHARE_PATTERNS[i][2];
            }
        }

        return null;
    }

    document.addEventListener('click', function (event) {
        var target = event.target && event.target.closest ? event.target : null;

        if (!target) {
            return;
        }

        var button = target.closest('[data-copy-url], [data-share]');

        if (button && !button.matches('a[href]')) {
            sendEvent('share_click', button.getAttribute('data-share') || 'Copy link');
            return;
        }

        var link = target.closest('a[href]');

        if (!link) {
            return;
        }

        var url;

        try {
            url = new URL(link.href, window.location.href);
        } catch (e) {
            return;
        }

        if (url.protocol !== 'http:' && url.protocol !== 'https:') {
            return;
        }

        var network = link.getAttribute('data-share') || shareNetwork(url);

        if (network) {
            sendEvent('share_click', network);
        } else if (url.hostname !== window.location.hostname) {
            sendEvent('outbound_click', url.href);
        }
    }, true);
})();
