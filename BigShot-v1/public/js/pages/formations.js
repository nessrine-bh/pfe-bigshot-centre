/* ═══════════════════════════════════════════════════════════
   BIG SHOT Learning Center — formations.js
   Filtres par catégorie et modalité
═══════════════════════════════════════════════════════════ */

document.addEventListener('DOMContentLoaded', () => {

  const catBtns    = document.querySelectorAll('.filtre-btn[data-cat]');
  const modaliteSel = document.getElementById('filterModalite');
  const grid       = document.getElementById('formationsGrid');
  const noResults  = document.getElementById('noResults');
  const countEl    = document.getElementById('formationsCount');

  let activeCat      = 'all';
  let activeModalite = 'all';

  function applyFilters() {
    const cards = grid.querySelectorAll('[data-cat]');
    let visible = 0;

    cards.forEach(card => {
      const cat      = card.dataset.cat;
      const modalite = card.dataset.modalite;

      const catOk      = activeCat      === 'all' || cat      === activeCat;
      const modaliteOk = activeModalite === 'all' || modalite === activeModalite;

      if (catOk && modaliteOk) {
        card.classList.remove('col-hidden');
        visible++;
      } else {
        card.classList.add('col-hidden');
      }
    });

    countEl.textContent = visible + ' formation' + (visible > 1 ? 's' : '');
    noResults.style.display = visible === 0 ? 'block' : 'none';
  }

  catBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      catBtns.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activeCat = btn.dataset.cat;
      applyFilters();
    });
  });

  if (modaliteSel) {
    modaliteSel.addEventListener('change', () => {
      activeModalite = modaliteSel.value;
      applyFilters();
    });
  }

  applyFilters();
});

function resetFilters() {
  document.querySelector('.filtre-btn[data-cat="all"]').click();
  const sel = document.getElementById('filterModalite');
  if (sel) sel.value = 'all';
  document.getElementById('filterModalite').dispatchEvent(new Event('change'));
}