(function () {
    'use strict';

    var form = document.getElementById('order-form');
    if (!form) {
        return;
    }

    var body = form.querySelector('#lines tbody');
    var template = document.getElementById('line-template');
    var addButton = document.getElementById('add-line');
    var totalOutput = document.getElementById('order-total');
    var nextIndex = Number(body.dataset.nextIndex) || body.rows.length;

    function format(n) {
        return n.toLocaleString('fr-FR');
    }

    function lineTotal(row) {
        var option = row.querySelector('select').selectedOptions[0];
        var price = option ? Number(option.dataset.price) || 0 : 0;
        var quantity = row.querySelector('.js-qty').value.trim();
        return /^\d+$/.test(quantity) ? price * Number(quantity) : 0;
    }

    function refresh() {
        var total = 0;
        Array.prototype.forEach.call(body.rows, function (row) {
            var subtotal = lineTotal(row);
            row.querySelector('output').textContent = subtotal > 0 ? format(subtotal) + ' Ar' : '—';
            total += subtotal;
        });
        totalOutput.textContent = format(total);
    }

    function showRemoveButtons() {
        body.querySelectorAll('.js-remove').forEach(function (button) {
            button.hidden = false;
        });
    }

    addButton.addEventListener('click', function () {
        var html = template.innerHTML.split('__INDEX__').join(String(nextIndex));
        nextIndex += 1;
        body.insertAdjacentHTML('beforeend', html);
        showRemoveButtons();
        body.lastElementChild.querySelector('select').focus();
        refresh();
    });

    body.addEventListener('click', function (event) {
        var button = event.target.closest('.js-remove');
        if (!button) {
            return;
        }
        var row = button.closest('tr');
        if (body.rows.length > 1) {
            row.remove();
        } else {
            row.querySelector('select').value = '';
            row.querySelector('.js-qty').value = '1';
            row.querySelector('input[type="hidden"]').value = '';
        }
        refresh();
    });

    body.addEventListener('input', refresh);
    body.addEventListener('change', refresh);

    addButton.hidden = false;
    showRemoveButtons();
    refresh();
}());