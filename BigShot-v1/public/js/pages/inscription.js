const photoInput = document.getElementById('inscription_form_profil_photoProfil');
const photoPreview = document.getElementById('photoPreview');

if (photoInput && photoPreview) {
    photoInput.addEventListener('change', function () {
        const file = this.files[0];
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = e => photoPreview.src = e.target.result;
            reader.readAsDataURL(file);
        }
    });
}