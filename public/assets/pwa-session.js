'use strict';
(() => {
    const installed = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    if (!installed) return;

    const remember = document.querySelector('input[name="remember"][data-pwa-default]');
    if (remember) remember.checked = true;

    // Resume forms after the OS suspends the PWA. Never replay a submitted action.
    const viewer = document.currentScript.dataset.viewer;
    const csrf = document.querySelector('meta[name="csrf-token"]');
    let lastCheck = Date.now();
    let checking = false;

    async function resume() {
        if (document.hidden || checking || Date.now() - lastCheck < 15 * 60 * 1000) return;
        checking = true;
        try {
            const response = await fetch('/session/resume', {
                cache: 'no-store', mode: 'same-origin', credentials: 'same-origin',
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}
            });
            if (!response.ok) return;
            const state = await response.json();
            if (state.viewer !== viewer) {
                // Do not bind a form from a previous account to another login.
                location.replace(location.href);
                return;
            }
            if (!state.csrf) return;
            csrf.content = state.csrf;
            document.querySelectorAll('form input[type="hidden"][name="_token"]').forEach(field => {
                if (new URL(field.form.action, location.href).origin === location.origin) field.value = state.csrf;
            });
            lastCheck = Date.now();
        } catch {
            // Keep offline drafts intact. Retry on reconnect or the next foreground event.
        } finally {
            checking = false;
        }
    }

    document.addEventListener('visibilitychange', resume);
    window.addEventListener('pageshow', resume);
    window.addEventListener('online', resume);
})();
