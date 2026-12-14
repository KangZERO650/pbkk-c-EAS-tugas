(() => {
    'use strict';

    const toastEl = document.getElementById('prototypeToast');
    const toastMsgEl = document.getElementById('prototypeToastMessage');
    const toastInstance = toastEl ? new bootstrap.Toast(toastEl, { delay: 3800 }) : null;

    document.querySelectorAll('.prototype-action').forEach((el) => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            if (!toastInstance || !toastMsgEl) return;
            const label = el.dataset.actionLabel || 'Fitur ini';
            toastMsgEl.textContent = `${label} sedang disiapkan di tahap berikutnya.`;
            toastInstance.show();
        });
    });
})();
