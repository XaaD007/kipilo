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

    // Demande de confirmation : <form data-confirmer="Message ?">
    document.querySelectorAll('form[data-confirmer]').forEach(function (form) {
        form.addEventListener('submit', function (evt) {
            if (!window.confirm(form.getAttribute('data-confirmer'))) {
                evt.preventDefault();
            }
        });
    });
});
