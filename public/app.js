// Petites interactions du site (aucune bibliothèque).

// 1. Boutons qui ouvrent une boîte de dialogue : <button data-ouvre="id-du-dialogue">
document.querySelectorAll('[data-ouvre]').forEach(function (bouton) {
    bouton.addEventListener('click', function () {
        document.getElementById(bouton.dataset.ouvre).showModal();
    });
});

// 2. Boutons qui ferment la boîte de dialogue : <button data-ferme>
document.querySelectorAll('[data-ferme]').forEach(function (bouton) {
    bouton.addEventListener('click', function () {
        bouton.closest('dialog').close();
    });
});

// 3. Formulaires ou boutons avec data-confirmer="Message" : demande une confirmation.
document.querySelectorAll('[data-confirmer]').forEach(function (element) {
    var evenement = (element.tagName === 'FORM') ? 'submit' : 'click';
    element.addEventListener(evenement, function (event) {
        if (!confirm(element.dataset.confirmer)) {
            event.preventDefault();
        }
    });
});

// 4. Liste déroulante qui envoie le formulaire dès qu'on la change : <select data-envoi-auto>
document.querySelectorAll('[data-envoi-auto]').forEach(function (liste) {
    liste.addEventListener('change', function () {
        liste.form.submit();
    });
});

// 4 bis. Recherche textuelle : envoie le formulaire 500 ms après la dernière frappe
// (et non à chaque lettre). Sans JavaScript, le bouton de recherche ou Entrée fonctionne.
document.querySelectorAll('[data-recherche-auto]').forEach(function (champ) {
    var minuteur = null;
    var derniereValeur = champ.value;
    // Après le rechargement, on redonne le focus au champ, curseur à la fin.
    if (sessionStorage.getItem('focus-recherche') === champ.id) {
        sessionStorage.removeItem('focus-recherche');
        champ.focus();
        champ.setSelectionRange(champ.value.length, champ.value.length);
    }
    champ.addEventListener('input', function () {
        clearTimeout(minuteur);
        minuteur = setTimeout(function () {
            if (champ.value !== derniereValeur) {
                sessionStorage.setItem('focus-recherche', champ.id);
                champ.form.submit();
            }
        }, 500);
    });
});

// 5. Formulaire de commande : ajoute une ligne "produit + quantité".
var boutonAjout = document.getElementById('ajouter-ligne');
if (boutonAjout) {
    boutonAjout.addEventListener('click', function () {
        var lignes = document.getElementById('lignes-commande');
        var copie = lignes.lastElementChild.cloneNode(true);
        var numero = lignes.children.length;

        // On vide la copie et on change les identifiants pour que les labels restent justes.
        var liste = copie.querySelector('select');
        var quantite = copie.querySelector('input');
        liste.id = 'produit-' + numero;
        liste.value = '';
        quantite.id = 'quantite-' + numero;
        quantite.value = '';
        copie.querySelectorAll('label')[0].htmlFor = liste.id;
        copie.querySelectorAll('label')[1].htmlFor = quantite.id;

        lignes.appendChild(copie);
    });
}

// 6. Icône "œil" : affiche ou masque le mot de passe tapé.
document.querySelectorAll('[data-oeil]').forEach(function (bouton) {
    bouton.addEventListener('click', function () {
        var champ = document.getElementById(bouton.dataset.oeil);
        var visible = (champ.type === 'password');
        champ.type = visible ? 'text' : 'password';
        bouton.setAttribute('aria-pressed', visible ? 'true' : 'false');
        bouton.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        champ.focus();
    });
});

// 6 bis. Copie un code de démonstration sans nécessiter de bibliothèque externe.
document.querySelectorAll('[data-copier]').forEach(function (bouton) {
    bouton.addEventListener('click', async function () {
        var cible = document.getElementById(bouton.dataset.copier);
        if (!cible) return;

        try {
            await navigator.clipboard.writeText(cible.textContent.trim());
            bouton.querySelector('span').textContent = 'Copié';
        } catch (erreur) {
            var selection = window.getSelection();
            var plage = document.createRange();
            plage.selectNodeContents(cible);
            selection.removeAllRanges();
            selection.addRange(plage);
            bouton.querySelector('span').textContent = 'Sélectionné';
        }
    });
});

// 7. Validation en direct : quand on quitte un champ, on affiche l'erreur ou une coche.
document.querySelectorAll('form').forEach(function (formulaire) {
    formulaire.querySelectorAll('input[required], input[type=email], input[type=number], select[required], textarea').forEach(function (champ) {
        champ.addEventListener('blur', function () {
            var bloc = champ.closest('.champ');
            if (!bloc) {
                return;
            }
            // On enlève l'ancien message de validation en direct.
            bloc.querySelectorAll('.erreur-direct, .coche').forEach(function (m) { m.remove(); });
            bloc.classList.remove('champ-erreur', 'champ-valide');
            // Un champ vide n'est pas vérifié ici : le navigateur le signale à l'envoi.
            if (champ.value === '') {
                return;
            }

            var message = document.createElement('p');
            if (champ.checkValidity()) {
                bloc.classList.add('champ-valide');
                message.className = 'coche';
                message.textContent = '✓ Correct';
            } else {
                bloc.classList.add('champ-erreur');
                message.className = 'erreur erreur-direct';
                message.textContent = '✕ ' + champ.validationMessage;
            }
            bloc.appendChild(message);
        });
    });

    // 8. À l'envoi : le bouton est désactivé et affiche son texte d'attente.
    // Seuls les boutons qui ont un attribut data-attente="Texte…" sont concernés.
    formulaire.addEventListener('submit', function (event) {
        if (event.defaultPrevented) {
            return;
        }
        if (formulaire.dataset.soumissionEnCours === 'oui') {
            event.preventDefault();
            return;
        }
        formulaire.dataset.soumissionEnCours = 'oui';
        var bouton = formulaire.querySelector('button[type=submit][data-attente]');
        if (bouton) {
            // setTimeout : on laisse d'abord partir le formulaire.
            setTimeout(function () {
                bouton.disabled = true;
                bouton.textContent = bouton.dataset.attente;
            }, 0);
        }
    });
});

// Après une réponse de validation, place le focus sur le message d'erreur global.
var erreurAFocaliser = document.querySelector('[data-focus-erreur]');
if (erreurAFocaliser) {
    erreurAFocaliser.focus();
}
