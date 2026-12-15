document.addEventListener('DOMContentLoaded', function () {
    const forms = document.querySelectorAll('[data-connection-guard]');
    forms.forEach(function (form) {
        const status = document.createElement('p');
        status.setAttribute('role', 'status');
        status.setAttribute('aria-live', 'polite');
        form.prepend(status);

        function updateConnection() {
            if (!navigator.onLine) {
                status.textContent = 'Connexion réseau indisponible. Vos champs sont conservés. Vérifiez votre connexion puis réessayez.';
                status.className = 'flash-msg flash-error';
            } else if (status.dataset.failed === 'true') {
                status.textContent = 'Envoi non confirmé. Vous pouvez réessayer.';
                status.className = 'flash-msg flash-error';
            } else {
                status.textContent = '';
                status.className = '';
            }
        }

        window.addEventListener('online', updateConnection);
        window.addEventListener('offline', updateConnection);
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (!navigator.onLine) {
                updateConnection();
                return;
            }
            const buttons = form.querySelectorAll('button[type="submit"]');
            buttons.forEach(function (button) { button.disabled = true; });
            status.textContent = 'Envoi en cours…';
            try {
                const response = await fetch(form.action, {
                    method: form.method,
                    body: new FormData(form),
                    credentials: 'same-origin',
                    redirect: 'follow'
                });
                if (!response.ok) throw new Error('Request failed');
                window.location.assign(response.url);
            } catch (error) {
                status.dataset.failed = 'true';
                updateConnection();
                buttons.forEach(function (button) { button.disabled = false; button.textContent = 'Réessayer'; });
            }
        });
        updateConnection();
    });
});
