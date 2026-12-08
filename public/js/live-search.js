(function () {
    var inputs = document.querySelectorAll('input[data-live-search]');

    inputs.forEach(function (input) {
        var form = input.form;
        if (!form) return;

        var timer = null;
        var lastSent = input.value;

        // Après rechargement : focus dans le champ, curseur à la fin
        if (input.hasAttribute('autofocus')) {
            var len = input.value.length;
            input.focus();
            input.setSelectionRange(len, len);
        }

        input.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                var value = input.value;

                // Rien n'a changé depuis le dernier envoi
                if (value === lastSent) return;
                // Un seul caractère : on attend d'en avoir plus
                if (value.trim().length === 1) return;

                lastSent = value;

                // Un nouveau filtre ramène à la page 1
                var page = form.querySelector('input[name="page"]');
                if (page) page.value = '1';

                form.requestSubmit();
            }, 400);
        });
    });
})();