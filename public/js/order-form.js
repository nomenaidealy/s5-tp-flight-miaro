/*
 * Fiche passage : lignes d'actes.
 * - choix en deux temps : catégorie, puis acte de cette catégorie ;
 * - ajout / retrait de lignes ;
 * - sous-totaux et total estimés (le serveur recalcule à l'enregistrement).
 */
(function () {
    'use strict';

    var form = document.getElementById('order-form');
    if (!form) {
        return;
    }

    var list = document.getElementById('lines');
    var template = document.getElementById('line-template');
    var addButton = document.getElementById('add-line');
    var totalOutput = document.getElementById('order-total');
    var nextIndex = Number(list.dataset.nextIndex) || list.children.length;

    function format(n) {
        return n.toLocaleString('fr-FR');
    }

    function rows() {
        return Array.prototype.slice.call(list.querySelectorAll('[data-line]'));
    }

    /* ---------- Catégorie → acte ---------- */

    // Mémorise toutes les options d'actes d'une ligne (avant filtrage)
    function setupLine(row) {
        var category = row.querySelector('.js-category');
        var product = row.querySelector('.js-product');
        if (!category || !product || product.dataset.ready) {
            return;
        }
        product.dataset.ready = '1';

        row._allOptions = Array.prototype.map.call(
            product.querySelectorAll('option[data-category]'),
            function (o) { return o.cloneNode(true); }
        );

        row.querySelector('[data-category-field]').hidden = false;
        fillProducts(row, product.value);
    }

    function fillProducts(row, keepValue) {
        var category = row.querySelector('.js-category');
        var product = row.querySelector('.js-product');
        var chosen = category.value;

        product.textContent = '';

        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.dataset.price = '0';
        placeholder.textContent = chosen ? 'Choisir un acte…' : "Choisissez d'abord une catégorie";
        product.appendChild(placeholder);

        row._allOptions.forEach(function (o) {
            if (o.dataset.category === chosen) {
                var copy = o.cloneNode(true);
                copy.selected = copy.value === keepValue;
                product.appendChild(copy);
            }
        });

        product.disabled = !chosen;
        if (product.value !== keepValue) {
            product.value = '';
        }
    }

    list.addEventListener('change', function (event) {
        if (event.target.classList.contains('js-category')) {
            var row = event.target.closest('[data-line]');
            fillProducts(row, '');
            if (event.target.value) {
                row.querySelector('.js-product').focus();
            }
        }
        refresh();
    });

    /* ---------- Totaux ---------- */

    function lineTotal(row) {
        var option = row.querySelector('.js-product').selectedOptions[0];
        var price = option ? Number(option.dataset.price) || 0 : 0;
        var quantity = row.querySelector('.js-qty').value.trim();
        return /^\d+$/.test(quantity) ? price * Number(quantity) : 0;
    }

    function refresh() {
        var total = 0;
        rows().forEach(function (row) {
            var subtotal = lineTotal(row);
            row.querySelector('output').textContent = subtotal > 0 ? format(subtotal) + ' Ar' : '—';
            total += subtotal;
        });
        totalOutput.textContent = format(total);
    }

    /* ---------- Ajout / retrait ---------- */

    function showRemoveButtons() {
        list.querySelectorAll('.js-remove').forEach(function (button) {
            button.hidden = false;
        });
    }

    addButton.addEventListener('click', function () {
        var html = template.innerHTML.split('__INDEX__').join(String(nextIndex));
        nextIndex += 1;
        list.insertAdjacentHTML('beforeend', html);
        var row = list.lastElementChild;
        setupLine(row);
        showRemoveButtons();
        row.querySelector('.js-category').focus();
        refresh();
    });

    list.addEventListener('click', function (event) {
        var button = event.target.closest('.js-remove');
        if (!button) {
            return;
        }
        var row = button.closest('[data-line]');
        if (rows().length > 1) {
            row.remove();
            addButton.focus();
        } else {
            row.querySelector('.js-category').value = '';
            fillProducts(row, '');
            row.querySelector('.js-qty').value = '1';
            row.querySelector('input[type="hidden"]').value = '';
        }
        refresh();
    });

    list.addEventListener('input', refresh);

    rows().forEach(setupLine);
    addButton.hidden = false;
    showRemoveButtons();
    refresh();
}());
