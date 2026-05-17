/* ═══════════════════════════════════════════════════════
   Big Shot — connexion.js
═══════════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', () => {

    const formulaire = document.querySelector('form');
    const champEmail = document.getElementById('username');
    const champMotDePasse = document.getElementById('password');

    // ─── VALIDATION EMAIL ─────────────────────────────
    champEmail.addEventListener('blur', () => {
        if (!champEmail.value.trim()) return; // vide → on ne fait rien
        const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!regexEmail.test(champEmail.value.trim())) {
            afficherErreur(champEmail, 'Veuillez saisir un email valide.');
        } else {
            effacerErreur(champEmail);
        }
    });

    champEmail.addEventListener('input', () => {
        if (!champEmail.value.trim()) return; // vide → on efface l'erreur sans en créer
        const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (regexEmail.test(champEmail.value.trim())) {
            effacerErreur(champEmail);
        }
    });

    // ─── VALIDATION MOT DE PASSE ──────────────────────
    champMotDePasse.addEventListener('blur', () => {
        if (!champMotDePasse.value) return; // vide → on ne fait rien
        effacerErreur(champMotDePasse);
    });

    champMotDePasse.addEventListener('input', () => {
        if (champMotDePasse.value) effacerErreur(champMotDePasse);
    });
    // ─── VALIDATION À LA SOUMISSION ───────────────────
    formulaire.addEventListener('submit', (evenement) => {
        let estValide = true;

        if (!champEmail.value.trim()) {
            afficherErreur(champEmail, 'Veuillez saisir votre adresse email.');
            estValide = false;
        }

        if (!champMotDePasse.value) {
            afficherErreur(champMotDePasse, 'Veuillez saisir votre mot de passe.');
            estValide = false;
        }

        if (!estValide) evenement.preventDefault();
    });

    // ─── FONCTIONS UTILITAIRES ────────────────────────
    function afficherErreur(champ, message) {
        effacerErreur(champ);
        champ.classList.add('is-invalid');

        const erreur = document.createElement('div');
        erreur.className = 'message-erreur';
        erreur.style.cssText = 'font-size:12px;color:#dc3545;margin-top:4px;display:flex;align-items:center;gap:4px;';
        erreur.innerHTML = `<i class="bi bi-exclamation-circle"></i> ${message}`;

        champ.parentNode.appendChild(erreur);
    }

    function effacerErreur(champ) {
        champ.classList.remove('is-invalid');
        const existante = champ.parentNode.querySelector('.message-erreur');
        if (existante) existante.remove();
    }

});