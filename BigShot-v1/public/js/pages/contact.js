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

    el.classList.toggle('is-invalid', !valid);
    if (error) error.classList.toggle('visible', !valid);

    return valid;
  }

  // Validation en temps réel uniquement (le submit est géré par PHP)
  fields.forEach(f => {
    const el = document.getElementById(f.id);
    if (el) el.addEventListener('blur', () => validateField(f));
  });

});