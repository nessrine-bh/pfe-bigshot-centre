/* ═══════════════════════════════════════════════════════════
   BIG SHOT Learning Center — main.js
═══════════════════════════════════════════════════════════ */

// ─── SCROLL REVEAL (déjà présent normalement) ───
const revealObserver = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.classList.add('visible');
      revealObserver.unobserve(e.target);
    }
  });
}, { threshold: 0.12 });

document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));

/* ─── COUNTER ANIMATION ──────────────────── */
function animateCounter(el, target) {
  let start = 0;
  const duration = 1800;

  const step = (timestamp) => {
    if (!start) start = timestamp;
    const progress = Math.min((timestamp - start) / duration, 1);
    const ease = 1 - Math.pow(1 - progress, 3);

    if (target < 10) {
      el.textContent = (ease * target).toFixed(1);
    } else {
      el.textContent = Math.floor(ease * target);
    }

    if (progress < 1) requestAnimationFrame(step);
  };

  requestAnimationFrame(step);
}

const statNums = document.querySelectorAll('.stat-num');

const statsObserver = new IntersectionObserver((entries) => {
  entries.forEach(entry => {
    if (!entry.isIntersecting) return;

    const el   = entry.target;
    const text = el.textContent;
    const match = text.match(/[\d.]+/);

    if (match) {
      const num      = parseFloat(match[0]);
      const span     = el.querySelector('span');
      const finalVal = num < 10 ? num.toFixed(1) : Math.floor(num);

      el.textContent = '';
      if (span) el.appendChild(span);

      animateCounter(el, num);

      // Restore the <span> suffix after animation completes
      if (span) {
        setTimeout(() => {
          el.textContent = finalVal;
          el.appendChild(span);
        }, 1810);
      }
    }

    statsObserver.unobserve(el);
  });
}, { threshold: 0.5 });

statNums.forEach(el => statsObserver.observe(el));