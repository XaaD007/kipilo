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

    // Saisie d'une opération : champs selon recette / dépense / transfert
    document.querySelectorAll('form[data-operation]').forEach(function (form) {
        var categorie = form.querySelector('#categorie_id');
        var libelleCompte = form.querySelector('[data-libelle-compte]');
        function appliquer() {
            var choisi = form.querySelector('input[name="sens"]:checked');
            var sens = choisi ? choisi.value : '';
            form.querySelectorAll('[data-sens-zone]').forEach(function (zone) {
                zone.hidden = zone.getAttribute('data-sens-zone').split(' ').indexOf(sens) === -1;
            });
            if (categorie) {
                categorie.querySelectorAll('optgroup').forEach(function (g) {
                    var visible = g.getAttribute('data-sens') === sens;
                    g.hidden = !visible;
                    g.disabled = !visible;
                });
                var opt = categorie.options[categorie.selectedIndex];
                if (opt && opt.parentNode.tagName === 'OPTGROUP' && opt.parentNode.getAttribute('data-sens') !== sens) {
                    categorie.value = '';
                }
            }
            if (libelleCompte) {
                libelleCompte.textContent = libelleCompte.getAttribute(sens === 'transfert' ? 'data-texte-transfert' : 'data-texte-normal');
            }
        }
        form.querySelectorAll('input[name="sens"]').forEach(function (r) { r.addEventListener('change', appliquer); });
        appliquer();
    });

    // Paiement de cotisation : choix du compte seulement si la recette est créée en compta
    document.querySelectorAll('[data-montre-si]').forEach(function (zone) {
        var caseACocher = document.getElementById(zone.getAttribute('data-montre-si'));
        if (!caseACocher) { return; }
        function appliquer() { zone.hidden = !caseACocher.checked; }
        caseACocher.addEventListener('change', appliquer);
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
