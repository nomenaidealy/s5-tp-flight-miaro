// Le CSS replie le menu mobile seulement si le JS est actif
document.documentElement.classList.add('js');

// Menu mobile : bouton « Menu »
(function () {
    var toggle = document.querySelector('[data-nav-toggle]');
    var nav = document.getElementById('site-nav');
    if (!toggle || !nav) {
        return;
    }

    function setOpen(open) {
        nav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    toggle.addEventListener('click', function () {
        setOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && nav.classList.contains('is-open')) {
            setOpen(false);
            toggle.focus();
        }
    });
}());

// Filtres de liste repliables sur mobile (bouton « Filtres »)
document.querySelectorAll('[data-filters-toggle]').forEach(function (toggle) {
    var panel = document.getElementById(toggle.getAttribute('aria-controls'));
    if (!panel) {
        return;
    }
    toggle.addEventListener('click', function () {
        var open = toggle.getAttribute('aria-expanded') !== 'true';
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        panel.classList.toggle('is-open', open);
        if (open) {
            var first = panel.querySelector('select, input:not([type="hidden"])');
            if (first) {
                first.focus();
            }
        }
    });
});

// Graphiques défilants (mobile) : afficher d'abord les périodes les plus récentes
document.querySelectorAll('.chart-scroll').forEach(function (box) {
    box.scrollLeft = box.scrollWidth;
});

// Évite le double envoi des formulaires POST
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
