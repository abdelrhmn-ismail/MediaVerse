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
})();
