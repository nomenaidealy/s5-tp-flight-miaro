document.addEventListener('submit', function (event) {
    var form = event.target;
    if (form.method.toLowerCase() !== 'post') {
        return;
    }
    var button = form.querySelector('button[type="submit"]');
    if (button) {
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.dataset.label = button.textContent;
        button.textContent = 'Envoi en cours…';
    }
});

window.addEventListener('pageshow', function (event) {
    if (!event.persisted) {
        return;
    }

    document.querySelectorAll('button[aria-busy="true"]').forEach(function (button) {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.textContent = button.dataset.label;
    });
});
