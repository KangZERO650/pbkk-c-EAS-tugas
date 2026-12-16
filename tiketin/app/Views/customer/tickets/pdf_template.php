<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Ticket <?= esc($ticket['ticket_code']) ?></title>
    <?php
    $statusBg = match ((string) $ticket['status']) {
        'Valid'     => '#0F8A5F',
        'Cancelled' => '#D9381E',
        default     => '#5A6270',
    };
    ?>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; color: #1C1F24; margin: 0; padding: 18px; background: #F6F6F5; }
        .ticket-box { background: #FFFFFF; border: 1.5px solid #1C1F24; border-radius: 8px; overflow: hidden; }
        .header { background: #1C1F24; color: #FFFFFF; padding: 14px 20px; border-bottom: 3px solid #D9381E; }
        .header table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 17px; font-weight: bold; letter-spacing: 0.5px; }
        .brand-sub { font-size: 9px; color: #C5CAD2; margin-top: 2px; }
        .badge { display: inline-block; background: <?= $statusBg ?>; color: #FFFFFF; font-weight: bold; font-size: 10px; padding: 4px 10px; border-radius: 4px; }
        .body { padding: 18px 20px; }
        .layout { width: 100%; border-collapse: collapse; }
        .layout td { vertical-align: top; }
        .title { font-size: 17px; font-weight: bold; color: #1C1F24; margin: 0 0 6px; }
        .cat { display: inline-block; font-size: 10px; color: #D9381E; font-weight: bold; border: 1px solid #D9381E; padding: 2px 8px; border-radius: 3px; margin-bottom: 12px; }
        .meta { width: 100%; border-collapse: collapse; font-size: 11px; }
        .meta td { padding: 4px 0; border-bottom: 1px solid #ECEEF0; }
        .meta tr:last-child td { border-bottom: none; }
        .label { color: #5A6270; width: 115px; }
        .val { font-weight: bold; color: #1C1F24; }
        .qr-cell { width: 174px; text-align: center; border-left: 1.5px dashed #DCDFE4; padding-left: 16px; }
        .qr-img { width: 144px; height: 144px; border: 1px solid #DCDFE4; padding: 5px; background: #FFFFFF; }
        .token { font-size: 9px; color: #5A6270; margin-top: 5px; word-break: break-all; }
        .token strong { color: #1C1F24; }
        .footer { background: #FAFAFA; border-top: 1px solid #DCDFE4; padding: 9px 20px; font-size: 9px; color: #5A6270; }
    </style>
</head>
<body>
    <div class="ticket-box">
        <div class="header">
            <table>
                <tr>
                    <td>
                        <div class="brand">TIKETIN</div>
                        <div class="brand-sub">E-Ticket resmi gerbang check-in</div>
                    </td>
                    <td style="text-align: right; vertical-align: middle;">
                        <span class="badge">Status: <?= esc((string) $ticket['status']) ?></span>
                    </td>
                </tr>
            </table>
        </div>

        <div class="body">
            <table class="layout">
                <tr>
                    <td style="padding-right: 16px;">
                        <div class="title"><?= esc($ticket['event_name']) ?></div>
                        <div class="cat"><?= esc($ticket['ticket_name']) ?></div>

                        <table class="meta">
                            <tr><td class="label">Nomor tiket</td><td class="val"><?= esc($ticket['ticket_code']) ?></td></tr>
                            <tr><td class="label">Nomor booking</td><td class="val"><?= esc($ticket['booking_code']) ?></td></tr>
                            <tr><td class="label">Nama peserta</td><td class="val"><?= esc($ticket['attendee_name']) ?></td></tr>
                            <tr><td class="label">Email peserta</td><td class="val"><?= esc($ticket['attendee_email']) ?></td></tr>
                            <tr><td class="label">Tanggal dan jam</td><td class="val"><?= esc($ticket['event_date']) ?> | <?= esc(substr((string) $ticket['start_time'], 0, 5)) ?> - <?= esc(substr((string) $ticket['end_time'], 0, 5)) ?> WIB</td></tr>
                            <tr><td class="label">Lokasi / venue</td><td class="val"><?= esc($ticket['venue']) ?></td></tr>
                            <?php if (! empty($ticket['address'])): ?>
                                <tr><td class="label">Alamat</td><td class="val"><?= esc($ticket['address']) ?></td></tr>
                            <?php endif; ?>
                        </table>
                    </td>
                    <td class="qr-cell">
                        <img src="<?= esc($qrDataUri) ?>" alt="QR Code" class="qr-img">
                        <div class="token"><strong><?= esc($ticket['ticket_code']) ?></strong></div>
                        <div class="token">Tunjukkan kode QR ini ke petugas saat check-in.</div>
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
