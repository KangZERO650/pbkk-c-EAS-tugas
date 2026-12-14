<?= $this->extend('layouts/officer') ?>

<?= $this->section('content') ?>
<div class="row g-4">
    <!-- Panel Pemindai QR -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm p-4" style="border-radius: 16px;">
            <h5 class="fw-bold mb-1" style="color: #123B72;"><i class="bi bi-qr-code-scan me-2 text-primary"></i>Validasi Tiket Check-in</h5>
            <p class="small text-muted mb-3">Pilih acara penugasan, lalu pindai QR Code dengan kamera atau masukkan kode tiket secara manual.</p>

            <?php if ($events === []): ?>
                <div class="alert alert-warning small mb-0">
                    Anda belum ditugaskan pada acara mana pun di <code>event_officers</code>. Hubungi Super Admin atau Event Organizer.
                </div>
            <?php else: ?>
                <div class="mb-3">
                    <label for="scannerEventSelect" class="form-label small fw-semibold">Acara Aktif</label>
                    <select id="scannerEventSelect" class="form-select">
                        <option value="">-- Otomatis sesuai tiket (semua acara penugasan) --</option>
                        <?php foreach ($events as $ev): ?>
                            <option value="<?= esc((string) $ev['id']) ?>"><?= esc($ev['event_name']) ?> (<?= esc($ev['event_date']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Kamera QR Scanner -->
                <div class="mb-3">
                    <div id="qrReader" class="rounded overflow-hidden border bg-dark" style="min-height: 220px;"></div>
                    <div class="d-flex gap-2 mt-2">
                        <button type="button" id="startCameraBtn" class="btn btn-outline-primary-custom btn-sm flex-grow-1">
                            <i class="bi bi-camera-video me-1"></i> Nyalakan Kamera QR
                        </button>
                        <button type="button" id="stopCameraBtn" class="btn btn-outline-secondary btn-sm d-none">
                            Hentikan Kamera
                        </button>
                    </div>
                </div>

                <!-- Fallback Input Manual -->
                <form id="manualCheckInForm" class="mt-3 pt-3 border-top">
                    <label for="manualQrInput" class="form-label small fw-semibold">Atau Masukkan Token QR / Kode Tiket Manual</label>
                    <div class="input-group">
                        <input type="text" id="manualQrInput" class="form-control" placeholder="TKT-2026... atau QR token" required>
                        <button type="submit" class="btn btn-secondary-custom px-3">Validasi</button>
                    </div>
                </form>

                <!-- Kotak Hasil Validasi -->
                <div id="scanResultBox" class="mt-4 d-none"></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Riwayat Check-in Terbaru -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm p-4 h-100" style="border-radius: 16px;">
            <h5 class="fw-bold mb-3" style="color: #123B72;">Riwayat Check-in Terbaru</h5>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Tiket &amp; Peserta</th>
                            <th>Acara</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="recentCheckInsBody">
                        <?php if ($recentCheckIns === []): ?>
                            <tr id="emptyCheckInRow"><td colspan="4" class="text-center small text-muted py-4">Belum ada riwayat check-in.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentCheckIns as $ci): ?>
                                <tr>
                                    <td class="small text-muted text-nowrap"><?= esc((string) $ci['checkin_time']) ?></td>
                                    <td class="small">
                                        <div class="fw-semibold"><?= esc($ci['ticket_code']) ?></div>
                                        <div class="text-muted" style="font-size: 0.76rem;"><?= esc($ci['attendee_name']) ?></div>
                                    </td>
                                    <td class="small"><?= esc($ci['event_name']) ?></td>
                                    <td>
                                        <span class="badge <?= $ci['status'] === 'success' ? 'bg-success' : 'bg-danger' ?>">
                                            <?= esc(ucfirst($ci['status'])) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
    const validateUrl = '<?= site_url('officer/validate') ?>';
    const eventSelect = document.getElementById('scannerEventSelect');
    const manualForm  = document.getElementById('manualCheckInForm');
    const manualInput = document.getElementById('manualQrInput');
    const resultBox   = document.getElementById('scanResultBox');
    const historyBody = document.getElementById('recentCheckInsBody');
    const startBtn    = document.getElementById('startCameraBtn');
    const stopBtn     = document.getElementById('stopCameraBtn');

    let csrfTokenName = '<?= csrf_token() ?>';
    let csrfTokenHash = document.querySelector('meta[name="csrf-token"]')?.content || '<?= csrf_hash() ?>';
    let isSubmitting  = false;
    let qrScanner     = null;

    const escapeHtml = (val) => String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');

    const renderResult = (data) => {
        if (!resultBox) return;
        resultBox.classList.remove('d-none');
        const cls = data.valid ? 'alert-success' : 'alert-danger';
        const icon = data.valid ? 'bi-check-circle-fill' : 'bi-x-octagon-fill';
        const ticketHtml = data.ticket
            ? `<div class="mt-2 pt-2 border-top small">
                 <div><strong>Peserta:</strong> ${escapeHtml(data.ticket.attendee_name || '-')}</div>
                 <div><strong>Kode Tiket:</strong> ${escapeHtml(data.ticket.ticket_code || '-')} (${escapeHtml(data.ticket.ticket_name || '-')})</div>
                 <div><strong>Acara:</strong> ${escapeHtml(data.event?.event_name || '-')}</div>
               </div>`
            : '';

        resultBox.innerHTML = `
            <div class="alert ${cls} mb-0">
                <div class="fw-bold"><i class="bi ${icon} me-1"></i> ${escapeHtml(data.message || 'Selesai')}</div>
                ${ticketHtml}
            </div>
        `;

        if (data.valid && historyBody && data.ticket) {
            const emptyRow = document.getElementById('emptyCheckInRow');
            if (emptyRow) emptyRow.remove();
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="small text-muted text-nowrap">${escapeHtml(data.checkin_time || '-')}</td>
                <td class="small"><div class="fw-semibold">${escapeHtml(data.ticket.ticket_code)}</div><div class="text-muted" style="font-size:0.76rem;">${escapeHtml(data.ticket.attendee_name)}</div></td>
                <td class="small">${escapeHtml(data.event?.event_name || '-')}</td>
                <td><span class="badge bg-success">Success</span></td>
            `;
            historyBody.prepend(tr);
        }
    };

    const submitCode = async (code) => {
        if (isSubmitting || !code.trim()) return;
        isSubmitting = true;
        try {
            const formData = new FormData();
            formData.append('qr_code', code.trim());
            formData.append('event_id', eventSelect ? eventSelect.value : '');
            formData.append(csrfTokenName, csrfTokenHash);

            const res  = await fetch(validateUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfTokenHash },
                body: formData,
            });
            const data = await res.json();
            if (data.csrf_hash) csrfTokenHash = data.csrf_hash;
            if (data.csrf_token) csrfTokenName = data.csrf_token;
            renderResult(data);
        } catch (err) {
            renderResult({ valid: false, message: 'Gagal terhubung ke server validasi.' });
        } finally {
            isSubmitting = false;
        }
    };

    if (manualForm) {
        manualForm.addEventListener('submit', (e) => {
            e.preventDefault();
            if (manualInput) {
                submitCode(manualInput.value);
                manualInput.value = '';
                manualInput.focus();
            }
        });
    }

    if (startBtn && stopBtn && window.Html5Qrcode) {
        startBtn.addEventListener('click', async () => {
            qrScanner = new Html5Qrcode('qrReader');
            try {
                await qrScanner.start(
                    { facingMode: 'environment' },
                    { fps: 8, qrbox: 200 },
                    (decodedText) => submitCode(decodedText)
                );
                startBtn.classList.add('d-none');
                stopBtn.classList.remove('d-none');
            } catch {
                renderResult({ valid: false, message: 'Kamera tidak tersedia atau izin ditolak. Gunakan input kode manual.' });
            }
        });

        stopBtn.addEventListener('click', async () => {
            if (qrScanner) {
                await qrScanner.stop();
                qrScanner.clear();
            }
            stopBtn.classList.add('d-none');
            startBtn.classList.remove('d-none');
        });
    }
})();
</script>
<?= $this->endSection() ?>
