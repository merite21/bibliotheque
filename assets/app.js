// ============================================================
// BiblioSys — app.js
// ============================================================

document.addEventListener('DOMContentLoaded', () => {

    // ── ROLE TABS (page login) ────────────────────────────
    const roleTabs = document.querySelectorAll('.role-tab input[type="radio"]');
    roleTabs.forEach(radio => {
        radio.addEventListener('change', () => {
            document.querySelectorAll('.role-tab span').forEach(s => s.parentElement.classList.remove('selected'));
            if (radio.checked) radio.parentElement.classList.add('selected');
        });
        if (radio.checked) radio.parentElement.classList.add('selected');
    });

    // ── AUTO-HIDE ALERTS ─────────────────────────────────
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity .5s ease, transform .5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-8px)';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });

    // ── CONFIRM BEFORE DELETE ─────────────────────────────
    // Already handled inline via onclick="return confirm(...)" in PHP templates

    // ── ANIMATE BAR CHART ─────────────────────────────────
    const barFills = document.querySelectorAll('.bar-fill');
    if (barFills.length) {
        // Reset to 0 then animate
        barFills.forEach(bar => {
            const target = bar.style.height;
            bar.style.height = '0%';
            requestAnimationFrame(() => {
                setTimeout(() => { bar.style.height = target; }, 100);
            });
        });
    }

    // ── ANIMATE TOP BARS ──────────────────────────────────
    const topBars = document.querySelectorAll('.top-bar');
    topBars.forEach(bar => {
        // CSS var animation handled by ::after pseudo-element
    });

    // ── STAT CARD COUNT-UP ────────────────────────────────
    const statNums = document.querySelectorAll('.stat-card-n');
    statNums.forEach(el => {
        const text  = el.textContent.trim();
        const match = text.match(/^([\d.]+)/);
        if (!match) return;
        const target = parseFloat(match[1]);
        const suffix = text.slice(match[1].length);
        if (target === 0 || target > 9999) return;

        let start = 0;
        const step = target / 30;
        const timer = setInterval(() => {
            start = Math.min(start + step, target);
            el.textContent = (Number.isInteger(target)
                ? Math.floor(start)
                : start.toFixed(2)) + suffix;
            if (start >= target) clearInterval(timer);
        }, 30);
    });

    // ── SEARCH BAR — LIVE FILTER (côté client, catalogue) ─
    const searchInput = document.querySelector('.books-grid-search');
    const bookCards   = document.querySelectorAll('.book-card');
    if (searchInput && bookCards.length) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.toLowerCase();
            bookCards.forEach(card => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(q) ? '' : 'none';
            });
        });
    }

    // ── MOBILE NAV TOGGLE ─────────────────────────────────
    const navToggle = document.querySelector('.nav-toggle');
    const navLinks  = document.querySelector('.nav-links');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            navLinks.classList.toggle('nav-open');
        });
    }

    // ── FORM VALIDATION FEEDBACK ──────────────────────────
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        const requiredFields = form.querySelectorAll('[required]');
        form.addEventListener('submit', (e) => {
            let valid = true;
            requiredFields.forEach(field => {
                field.style.borderColor = '';
                if (!field.value.trim()) {
                    field.style.borderColor = '#8b2020';
                    valid = false;
                }
            });
            if (!valid) {
                e.preventDefault();
                // Scroll to first invalid
                const first = form.querySelector('[required]:invalid, [style*="8b2020"]');
                if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    console.log('%cBiblioSys ', 'font-family:serif;font-size:1.5rem;color:#c9a84c;');
    console.log('%cSystème de gestion de bibliothèque', 'color:#6b6760;font-size:.85rem;');
});

