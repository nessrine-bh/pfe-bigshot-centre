// ── Formulaire de modification de profil ─────────────────────────────
const photoInputModif = document.getElementById('fichierPhoto');

if (photoInputModif && photoPreview) {
    photoInputModif.addEventListener('change', function () {
        const fichier = this.files[0];
        if (fichier && fichier.type.startsWith('image/')) {
            const lecteur = new FileReader();
            lecteur.onload = e => photoPreview.src = e.target.result;
            lecteur.readAsDataURL(fichier);
        }
    });
}