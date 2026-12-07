/* WCAG 2.1 / 2.2 AA helpers: keep ARIA state in sync with the visual sidebar UI. */
(function () {
    'use strict';

    var sidebar = document.getElementById('sidebar');
    if (!sidebar) {
        return;
    }

    var desktopToggle = document.querySelector('.toggle-btn');
    var mobileToggle = document.querySelector('.mobile-toggle');

    function sync() {
        if (desktopToggle) {
            desktopToggle.setAttribute('aria-expanded', String(!sidebar.classList.contains('minimized')));
        }
        if (mobileToggle) {
            mobileToggle.setAttribute('aria-expanded', String(sidebar.classList.contains('open')));
        }
    }

    // Mark the current page for screen readers (WCAG 3.2.3 / 2.4.8).
    document.querySelectorAll('.sidebar a.active').forEach(function (link) {
        link.setAttribute('aria-current', 'page');
    });

    sync();
    sidebar.addEventListener('transitionend', sync);
    window.addEventListener('resize', sync);

    if (desktopToggle) {
        desktopToggle.addEventListener('click', sync);
    }
    if (mobileToggle) {
        mobileToggle.addEventListener('click', sync);
    }
})();
