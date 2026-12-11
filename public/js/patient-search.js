/*
 * Fiche passage : recherche du patient (propriétaire ou animal) avec
 * autocomplétion. Combobox ARIA, délai de frappe, annulation des requêtes
 * dépassées, navigation au clavier (↑ ↓ Entrée Échap).
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-patient-search]');
    if (!root) {
        return;
    }

    var DELAY = 300;      // ms d'attente après la dernière frappe
    var MIN_CHARS = 2;

    var endpoint = root.dataset.endpoint;
    var input = root.querySelector('[role="combobox"]');
    var listbox = root.querySelector('[role="listbox"]');
    var hint = document.getElementById('customer_search-hint');
    var status = root.querySelector('[data-status]');
    var selected = root.querySelector('[data-selected]');
    var hidden = document.getElementById('customer_id');

    var timer = null;
    var controller = null;
    var results = [];
    var active = -1;

    root.hidden = false;

    function close() {
        listbox.hidden = true;
        listbox.textContent = '';
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        active = -1;
    }

    // Met en évidence la partie du nom qui correspond à la saisie (sans innerHTML)
    function highlight(el, text, query) {
        var i = text.toLowerCase().indexOf(query.toLowerCase());
        if (i < 0 || query === '') {
            el.textContent = text;
            return;
        }
        el.appendChild(document.createTextNode(text.slice(0, i)));
        var mark = document.createElement('mark');
        mark.textContent = text.slice(i, i + query.length);
        el.appendChild(mark);
        el.appendChild(document.createTextNode(text.slice(i + query.length)));
    }

    function meta(item) {
        return item.phone + (item.animals ? ' · 🐾 ' + item.animals : '');
    }

    function render(query) {
        listbox.textContent = '';
        active = -1;

        if (results.length === 0) {
            var empty = document.createElement('li');
            empty.className = 'combobox__status';
            empty.textContent = 'Aucun propriétaire ni animal trouvé.';
            listbox.appendChild(empty);
            status.textContent = 'Aucun résultat.';
        } else {
            results.forEach(function (item, i) {
                var li = document.createElement('li');
                li.id = 'customer-option-' + i;
                li.className = 'combobox__option';
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', 'false');

                var name = document.createElement('span');
                name.className = 'combobox__name';
                highlight(name, item.name, query);

                var info = document.createElement('span');
                info.className = 'combobox__meta';
                info.textContent = meta(item);

                li.appendChild(name);
                li.appendChild(info);
                li.addEventListener('mousedown', function (event) {
                    event.preventDefault(); // garde le focus dans le champ
                    choose(i);
                });
                listbox.appendChild(li);
            });
            status.textContent = results.length + ' résultat' + (results.length > 1 ? 's' : '') + '. Flèches pour parcourir, Entrée pour choisir.';
        }

        listbox.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    }

    function setActive(i) {
        var options = listbox.querySelectorAll('[role="option"]');
        if (options.length === 0) {
            return;
        }
        active = (i + options.length) % options.length;
        options.forEach(function (o, k) {
            o.setAttribute('aria-selected', k === active ? 'true' : 'false');
        });
        input.setAttribute('aria-activedescendant', options[active].id);
        options[active].scrollIntoView({ block: 'nearest' });
    }

    function choose(i) {
        var item = results[i];
        if (!item) {
            return;
        }
        hidden.value = String(item.id);
        selected.querySelector('[data-selected-name]').textContent = item.name;
        selected.querySelector('[data-selected-meta]').textContent = meta(item);
        selected.hidden = false;
        input.hidden = true;
        hint.hidden = true;
        input.removeAttribute('aria-invalid');
        close();
        status.textContent = item.name + ' sélectionné.';
        selected.querySelector('[data-clear]').focus();
    }

    function search(query) {
        if (controller) {
            controller.abort();
        }
        controller = new AbortController();

        listbox.textContent = '';
        var loading = document.createElement('li');
        loading.className = 'combobox__status';
        loading.textContent = 'Recherche…';
        listbox.appendChild(loading);
        listbox.hidden = false;

        fetch(endpoint + '?q=' + encodeURIComponent(query), {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: controller.signal
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                return response.json();
            })
            .then(function (data) {
                // Ignore une réponse arrivée après un changement de saisie
                if (input.value.trim() !== query) {
                    return;
                }
                results = Array.isArray(data) ? data : [];
                render(query);
            })
            .catch(function (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                listbox.textContent = '';
                var li = document.createElement('li');
                li.className = 'combobox__status';
                li.textContent = 'La recherche a échoué. Réessayez.';
                listbox.appendChild(li);
            });
    }

    input.addEventListener('input', function () {
        hidden.value = '';
        clearTimeout(timer);
        var query = input.value.trim();

        if (query.length < MIN_CHARS) {
            if (controller) {
                controller.abort();
            }
            close();
            return;
        }
        timer = setTimeout(function () { search(query); }, DELAY);
    });

    input.addEventListener('keydown', function (event) {
        var open = !listbox.hidden;
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (open) { setActive(active + 1); }
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (open) { setActive(active - 1); }
        } else if (event.key === 'Enter') {
            if (open && active >= 0) {
                event.preventDefault(); // ne soumet pas le formulaire
                choose(active);
            } else if (open && results.length === 1) {
                event.preventDefault();
                choose(0);
            }
        } else if (event.key === 'Escape') {
            if (open) {
                event.preventDefault();
                close();
            }
        }
    });

    input.addEventListener('blur', function () {
        setTimeout(close, 150);
    });

    selected.querySelector('[data-clear]').addEventListener('click', function () {
        hidden.value = '';
        selected.hidden = true;
        input.hidden = false;
        hint.hidden = false;
        input.value = '';
        results = [];
        input.focus();
    });
}());
