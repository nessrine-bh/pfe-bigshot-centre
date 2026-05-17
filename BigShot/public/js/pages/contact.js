/* ═══════════════════════════════════════════════════════════
   BIG SHOT  — contact.js
   Validation du formulaire de contact
═══════════════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', () => {

  const form = document.getElementById('contactForm');
  if (!form) return;

  const fields = [
    { id: 'prenom',  type: 'required' },
    { id: 'nom',     type: 'required' },
    { id: 'email',   type: 'email'    },
    { id: 'sujet',   type: 'required' },
    { id: 'message', type: 'required' },
  ];

  function validateField(field) {
    const el    = document.getElementById(field.id);
    const error = document.getElementById(field.id + '-error');
    if (!el) return true;

    let valid = true;

    if (field.type === 'required') {
      valid = el.value.trim() !== '';
    } else if (field.type === 'email') {
      valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(el.value.trim());
    }

    if (!valid) {
      el.classList.add('is-invalid');
      if (error) error.classList.add('visible');
    } else {
      el.classList.remove('is-invalid');
      if (error) error.classList.remove('visible');
    }
    return valid;
  }

  // Validation en temps réel à la saisie
  fields.forEach(f => {
    const el = document.getElementById(f.id);
    if (el) el.addEventListener('blur', () => validateField(f));
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();

    const allValid = fields.map(f => validateField(f)).every(Boolean);

    if (!allValid) return;

    // Simulation d'envoi
    const btn = document.getElementById('submitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Envoi en cours…';

    setTimeout(() => {
      form.reset();
      form.style.display = 'none';
      document.getElementById('form-success').style.display = 'flex';
      btn.disabled = false;
      btn.innerHTML = '<i class="bi bi-send"></i> Envoyer le message';
    }, 1500);
  });
});