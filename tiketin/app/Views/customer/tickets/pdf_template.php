<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Ticket <?= esc($ticket['ticket_code']) ?></title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; color: #0F172A; margin: 0; padding: 18px; background: #F1F5F9; }
        .ticket-box { background: #FFFFFF; border: 2px solid #123B72; border-radius: 10px; overflow: hidden; }
        .header { background: #123B72; color: #FFFFFF; padding: 14px 20px; }
        .header table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 18px; font-weight: bold; letter-spacing: 1px; }
        .badge { display: inline-block; background: #F59E0B; color: #0F172A; font-weight: bold; font-size: 11px; padding: 4px 10px; border-radius: 4px; }
        .body { padding: 18px 20px; }
        .layout { width: 100%; border-collapse: collapse; }
        .layout td { vertical-align: top; }
        .title { font-size: 17px; font-weight: bold; color: #123B72; margin: 0 0 6px; }
        .cat { font-size: 12px; color: #2563EB; font-weight: bold; margin-bottom: 12px; }
        .meta { width: 100%; border-collapse: collapse; font-size: 11px; }
        .meta td { padding: 4px 0; }
        .label { color: #64748B; width: 115px; }
        .val { font-weight: bold; color: #0F172A; }
        .qr-cell { width: 170px; text-align: center; border-left: 1px dashed #CBD5E1; padding-left: 16px; }
        .qr-img { width: 145px; height: 145px; border: 1px solid #E2E8F0; padding: 4px; }
        .token { font-size: 9px; color: #475569; margin-top: 4px; word-break: break-all; }
        .footer { background: #F8FAFC; border-top: 1px solid #E2E8F0; padding: 8px 20px; font-size: 9px; color: #64748B; }
    </style>
</head>
<body>
    <div class="ticket-box">
        <div class="header">
            <table>
                <tr>
                    <td class="brand">TIKETIN — E-TICKET RESMI</td>
                    <td style="text-align: right;"><span class="badge">STATUS: <?= esc(strtoupper((string) $ticket['status'])) ?></span></td>
                </tr>
            </table>
        </div>

        <div class="body">
            <table class="layout">
                <tr>
                    <td style="padding-right: 16px;">
                        <div class="title"><?= esc($ticket['event_name']) ?></div>
                        <div class="cat">Kategori Tiket: <?= esc($ticket['ticket_name']) ?></div>

                        <table class="meta">
                            <tr><td class="label">Nomor Tiket</td><td class="val"><?= esc($ticket['ticket_code']) ?></td></tr>
                            <tr><td class="label">Nomor Booking</td><td class="val"><?= esc($ticket['booking_code']) ?></td></tr>
                            <tr><td class="label">Nama Peserta</td><td class="val"><?= esc($ticket['attendee_name']) ?></td></tr>
                            <tr><td class="label">Email Peserta</td><td class="val"><?= esc($ticket['attendee_email']) ?></td></tr>
                            <tr><td class="label">Tanggal &amp; Jam</td><td class="val"><?= esc($ticket['event_date']) ?> | <?= esc(substr((string) $ticket['start_time'], 0, 5)) ?> - <?= esc(substr((string) $ticket['end_time'], 0, 5)) ?> WIB</td></tr>
                            <tr><td class="label">Lokasi / Venue</td><td class="val"><?= esc($ticket['venue']) ?></td></tr>
                            <?php if (! empty($ticket['address'])): ?>
                                <tr><td class="label">Alamat</td><td class="val"><?= esc($ticket['address']) ?></td></tr>
                            <?php endif; ?>
                        </table>
                    </td>
                    <td class="qr-cell">
                        <img src="<?= esc($qrDataUri) ?>" alt="QR Code" class="qr-img">
                        <div class="token"><strong><?= esc($ticket['ticket_code']) ?></strong></div>
                        <div class="token">Tunjukkan QR ini ke Ticket Officer saat check-in.</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="footer">
            Satu tiket berlaku untuk satu peserta dan satu kali check-in. Diterbitkan pada <?= esc((string) $ticket['issued_at']) ?> melalui TIKETIN.
        </div>
    </div>
</body>
</html>
