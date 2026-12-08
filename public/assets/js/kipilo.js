// Kipilo – petits comportements de l'interface (aucun script dans le HTML : CSP stricte).
document.addEventListener('DOMContentLoaded', function () {
    // Menu sur téléphone
    var bouton = document.querySelector('.entete-menu-bouton');
    var menu = document.getElementById('menu-principal');
    if (bouton && menu) {
        bouton.addEventListener('click', function () {
            var ouvert = menu.classList.toggle('menu-ouvert');
            bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
        });
    }

    // Fiche personne : n'afficher que les champs du type choisi (personne / organisation)
    document.querySelectorAll('[data-bascule-type]').forEach(function (bloc) {
        var form = bloc.closest('form');
        function appliquer() {
            var choisi = form.querySelector('input[name="type"]:checked');
            form.querySelectorAll('[data-type]').forEach(function (zone) {
                zone.hidden = !choisi || zone.getAttribute('data-type') !== choisi.value;
            });
        }
        bloc.addEventListener('change', appliquer);
        appliquer();
    });

    // Bouton d'impression
    document.querySelectorAll('[data-imprimer]').forEach(function (b) {
        b.addEventListener('click', function () { window.print(); });
    });

    // Demande de confirmation : <form data-confirmer="Message ?">
    document.querySelectorAll('form[data-confirmer]').forEach(function (form) {
        form.addEventListener('submit', function (evt) {
            if (!window.confirm(form.getAttribute('data-confirmer'))) {
                evt.preventDefault();
            }
        });
    });
});
