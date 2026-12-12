(() => {
    'use strict';

    const formatRupiah = (amount) =>
        'Rp' + Number(amount || 0).toLocaleString('id-ID');

    // Toast Helper untuk feedback tombol placeholder/prototype
    const toastEl = document.getElementById('prototypeToast');
    const toastMsgEl = document.getElementById('prototypeToastMessage');
    const toastInstance = toastEl ? new bootstrap.Toast(toastEl, { delay: 3800 }) : null;

    const showPrototypeToast = (message) => {
        if (!toastInstance || !toastMsgEl) return;
        toastMsgEl.textContent = message;
        toastInstance.show();
    };

    // State filter acara
    let selectedCategory = 'all';
    let searchQuery = '';

    const searchForm = document.getElementById('heroSearchForm');
    const searchKeywordInput = document.getElementById('searchKeyword');
    const searchCategorySelect = document.getElementById('searchCategory');
    const categoryChips = document.querySelectorAll('.category-chip');
    const footerCatLinks = document.querySelectorAll('.footer-cat-link');
    const eventItems = document.querySelectorAll('.event-item');
    const activeFilterBar = document.getElementById('activeFilterBar');
    const activeFilterSummary = document.getElementById('activeFilterSummary');
    const resetFilterBtn = document.getElementById('resetFilterBtn');
    const popularEmptyState = document.getElementById('popularEmptyState');
    const latestEmptyState = document.getElementById('latestEmptyState');

    const applyEventFilters = () => {
        const q = searchQuery.trim().toLowerCase();
        let popularVisible = 0;
        let latestVisible = 0;

        eventItems.forEach((item) => {
            const cat = item.dataset.category || '';
            const haystack = item.dataset.search || '';
            const matchCat = selectedCategory === 'all' || cat === selectedCategory;
            const matchQuery = q === '' || haystack.includes(q);
            const show = matchCat && matchQuery;

            item.classList.toggle('d-none', !show);

            if (show) {
                if (item.dataset.section === 'popular') popularVisible++;
                if (item.dataset.section === 'latest') latestVisible++;
            }
        });

        if (popularEmptyState) popularEmptyState.classList.toggle('d-none', popularVisible > 0);
        if (latestEmptyState) latestEmptyState.classList.toggle('d-none', latestVisible > 0);

        categoryChips.forEach((chip) => {
            chip.classList.toggle('active', chip.dataset.category === selectedCategory);
        });

        if (searchCategorySelect) {
            searchCategorySelect.value = selectedCategory;
        }

        const isFiltering = selectedCategory !== 'all' || q !== '';
        if (activeFilterBar && activeFilterSummary) {
            activeFilterBar.classList.toggle('d-none', !isFiltering);
            if (isFiltering) {
                const total = popularVisible + latestVisible;
                const catLabel = searchCategorySelect
                    ? searchCategorySelect.options[searchCategorySelect.selectedIndex].text
                    : selectedCategory;
                const parts = [];
                if (selectedCategory !== 'all') parts.push(`Kategori: ${catLabel}`);
                if (q !== '') parts.push(`Kata kunci: "${searchQuery.trim()}"`);
                activeFilterSummary.textContent = `Menampilkan ${total} acara (${parts.join(' • ')})`;
            }
        }
    };

    if (searchForm) {
        searchForm.addEventListener('submit', (e) => {
            e.preventDefault();
            searchQuery = searchKeywordInput ? searchKeywordInput.value : '';
            selectedCategory = searchCategorySelect ? searchCategorySelect.value : 'all';
            applyEventFilters();

            const targetSection = document.getElementById('populer');
            if (targetSection) {
                targetSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    }

    if (searchKeywordInput) {
        searchKeywordInput.addEventListener('input', () => {
            searchQuery = searchKeywordInput.value;
            applyEventFilters();
        });
    }

    if (searchCategorySelect) {
        searchCategorySelect.addEventListener('change', () => {
            selectedCategory = searchCategorySelect.value;
            applyEventFilters();
        });
    }

    categoryChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            selectedCategory = chip.dataset.category || 'all';
            applyEventFilters();
        });
    });

    footerCatLinks.forEach((link) => {
        link.addEventListener('click', () => {
            selectedCategory = link.dataset.category || 'all';
            applyEventFilters();
        });
    });

    if (resetFilterBtn) {
        resetFilterBtn.addEventListener('click', () => {
            selectedCategory = 'all';
            searchQuery = '';
            if (searchKeywordInput) searchKeywordInput.value = '';
            applyEventFilters();
        });
    }

    // Modal Detail Acara & Kalkulasi Harga Prototype (PRD 11.1)
    const eventModalEl = document.getElementById('eventDetailModal');
    const eventModal = eventModalEl ? new bootstrap.Modal(eventModalEl) : null;
    const adminFee = eventModalEl ? Number(eventModalEl.dataset.adminFee || 5000) : 5000;

    let currentEvent = null;
    let selectedTicketIdx = 0;
    let currentQty = 1;

    const modalPosterBanner = document.getElementById('modalPosterBanner');
    const modalEventCategory = document.getElementById('modalEventCategory');
    const modalEventTitle = document.getElementById('eventDetailModalLabel');
    const modalEventOrganizer = document.getElementById('modalEventOrganizer');
    const modalEventSchedule = document.getElementById('modalEventSchedule');
    const modalEventVenue = document.getElementById('modalEventVenue');
    const modalEventAddress = document.getElementById('modalEventAddress');
    const modalEventQuota = document.getElementById('modalEventQuota');
    const modalEventDescription = document.getElementById('modalEventDescription');
    const modalTicketList = document.getElementById('modalTicketList');
    const qtyInput = document.getElementById('ticketQtyInput');
    const qtyMinusBtn = document.getElementById('qtyMinusBtn');
    const qtyPlusBtn = document.getElementById('qtyPlusBtn');
    const calcSubtotalEl = document.getElementById('calcSubtotal');
    const calcAdminFeeEl = document.getElementById('calcAdminFee');
    const calcTotalEl = document.getElementById('calcTotal');
    const modalCheckoutBtn = document.getElementById('modalCheckoutBtn');

    const updatePriceSummary = () => {
        if (!currentEvent || !currentEvent.tickets?.length) return;
        const tier = currentEvent.tickets[selectedTicketIdx] || currentEvent.tickets[0];
        const maxQty = Math.min(tier.max_per_order || 5, tier.available || 1);
        if (currentQty > maxQty) currentQty = maxQty;
        if (currentQty < 1) currentQty = 1;

        if (qtyInput) {
            qtyInput.value = String(currentQty);
            qtyInput.max = String(maxQty);
        }

        const subtotal = tier.price * currentQty;
        const total = subtotal + adminFee;

        if (calcSubtotalEl) calcSubtotalEl.textContent = formatRupiah(subtotal);
        if (calcAdminFeeEl) calcAdminFeeEl.textContent = formatRupiah(adminFee);
        if (calcTotalEl) calcTotalEl.textContent = formatRupiah(total);
    };

    const renderTicketTiers = () => {
        if (!modalTicketList || !currentEvent) return;
        modalTicketList.innerHTML = '';

        currentEvent.tickets.forEach((tier, idx) => {
            const option = document.createElement('label');
            option.className = `ticket-tier-option d-flex justify-content-between align-items-center ${idx === selectedTicketIdx ? 'selected' : ''}`;
            option.innerHTML = `
                <div class="d-flex align-items-center gap-2">
                    <input class="form-check-input mt-0" type="radio" name="ticketTier" value="${idx}" ${idx === selectedTicketIdx ? 'checked' : ''}>
                    <div>
                        <div class="fw-semibold small">${tier.name}</div>
                        <div class="text-muted" style="font-size: 0.76rem;">Tersisa ${tier.available} tiket • Maks. ${tier.max_per_order}/transaksi</div>
                    </div>
                </div>
                <div class="fw-bold text-primary small">${formatRupiah(tier.price)}</div>
            `;

            option.addEventListener('click', () => {
                selectedTicketIdx = idx;
                currentQty = 1;
                renderTicketTiers();
                updatePriceSummary();
            });

            modalTicketList.appendChild(option);
        });
    };

    document.querySelectorAll('.open-event-modal').forEach((btn) => {
        btn.addEventListener('click', () => {
            try {
                currentEvent = JSON.parse(btn.dataset.event || '{}');
            } catch {
                return;
            }

            selectedTicketIdx = 0;
            currentQty = 1;

            if (modalPosterBanner && currentEvent.gradient) {
                modalPosterBanner.style.background = currentEvent.gradient;
            }
            if (modalEventCategory) modalEventCategory.textContent = currentEvent.category_name || '';
            if (modalEventTitle) modalEventTitle.textContent = currentEvent.event_name || '';
            if (modalEventOrganizer) modalEventOrganizer.textContent = `Diselenggarakan oleh ${currentEvent.organizer || '-'}`;
            if (modalEventSchedule) modalEventSchedule.textContent = `${currentEvent.event_date} • ${currentEvent.start_time}–${currentEvent.end_time} WIB`;
            if (modalEventVenue) modalEventVenue.textContent = `${currentEvent.venue}, ${currentEvent.city}`;
            if (modalEventAddress) modalEventAddress.textContent = currentEvent.address || '';
            if (modalEventQuota) modalEventQuota.textContent = `${currentEvent.available_qty} tiket`;
            if (modalEventDescription) modalEventDescription.textContent = currentEvent.description || '';

            renderTicketTiers();
            updatePriceSummary();

            if (eventModal) eventModal.show();
        });
    });

    if (qtyMinusBtn) {
        qtyMinusBtn.addEventListener('click', () => {
            if (currentQty > 1) {
                currentQty--;
                updatePriceSummary();
            }
        });
    }

    if (qtyPlusBtn) {
        qtyPlusBtn.addEventListener('click', () => {
            if (!currentEvent) return;
            const tier = currentEvent.tickets[selectedTicketIdx] || currentEvent.tickets[0];
            const maxQty = Math.min(tier.max_per_order || 5, tier.available || 1);
            if (currentQty < maxQty) {
                currentQty++;
                updatePriceSummary();
            }
        });
    }

    if (modalCheckoutBtn) {
        modalCheckoutBtn.addEventListener('click', () => {
            if (!currentEvent) return;
            const tier = currentEvent.tickets[selectedTicketIdx] || currentEvent.tickets[0];
            const total = tier.price * currentQty + adminFee;
            if (eventModal) eventModal.hide();
            showPrototypeToast(
                `Prototype Checkout: ${currentQty}x ${tier.name} (${currentEvent.event_name}) — Total ${formatRupiah(total)}. Integrasi booking & database disiapkan di sprint berikutnya.`
            );
        });
    }

    // Auth Modal Tab Sync & Prototype Submit
    const authModalEl = document.getElementById('authModal');
    if (authModalEl) {
        authModalEl.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            const targetTab = trigger?.dataset?.authTab || 'login';
            const tabBtn = document.getElementById(targetTab === 'register' ? 'register-tab' : 'login-tab');
            if (tabBtn) bootstrap.Tab.getOrCreateInstance(tabBtn).show();
        });
    }

    document.querySelectorAll('.prototype-auth-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const label = form.dataset.authAction || 'Autentikasi';
            const modalInst = authModalEl ? bootstrap.Modal.getInstance(authModalEl) : null;
            if (modalInst) modalInst.hide();
            form.reset();
            showPrototypeToast(`${label}: tombol masih dalam mode prototype (belum terhubung ke database).`);
        });
    });

    // Placeholder actions (link footer, CTA organizer, dll.)
    document.querySelectorAll('.prototype-action').forEach((el) => {
        el.addEventListener('click', (e) => {
            e.preventDefault();
            const label = el.dataset.actionLabel || 'Fitur ini';
            showPrototypeToast(`${label} masih dalam mode prototype (minSys Landing Page).`);
        });
    });
})();
