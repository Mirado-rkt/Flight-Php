document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || (form.method || 'get').toLowerCase() !== 'post') return;
    if (event.defaultPrevented) return;
    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }
    form.dataset.submitting = 'true';
    form.querySelectorAll('button[type="submit"], button:not([type])').forEach(function (button) {
        if (!button.dataset.originalText) {
            button.dataset.originalText = button.textContent;
        }
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Traitement en cours…';
    });
});

window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
        delete form.dataset.submitting;
        form.querySelectorAll('button[data-original-text]').forEach(function (button) {
            button.disabled = false;
            button.removeAttribute('aria-busy');
            button.textContent = button.dataset.originalText;
        });
    });
});
