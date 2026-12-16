<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= esc($report['title']) ?></title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1C1F24; margin: 0; padding: 14px; }
        .doc-header { border-bottom: 2.5px solid #D9381E; padding-bottom: 8px; margin-bottom: 12px; }
        .doc-brand { font-size: 9px; font-weight: bold; color: #D9381E; letter-spacing: 0.6px; margin-bottom: 3px; }
        h1 { color: #1C1F24; font-size: 15px; margin: 0 0 3px; }
        .meta { color: #5A6270; font-size: 9px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #1C1F24; color: #FFFFFF; padding: 6px 8px; text-align: left; font-size: 9.5px; }
        td { border-bottom: 1px solid #DCDFE4; padding: 5px 8px; color: #1C1F24; }
        tr:nth-child(even) td { background: #F6F6F5; }
        .summary { margin-top: 12px; padding: 8px 10px; background: #F6F6F5; border: 1px solid #DCDFE4; border-left: 3px solid #D9381E; font-weight: bold; color: #1C1F24; }
    </style>
</head>
<body>
    <div class="doc-header">
        <div class="doc-brand">TIKETIN LAPORAN RESMI</div>
        <h1><?= esc($report['title']) ?></h1>
        <div class="meta">Dicetak pada: <?= esc($generatedAt) ?></div>
    </div>

    <table>
        <thead>
            <tr>
                <?php foreach ($report['columns'] as $col): ?>
                    <th><?= esc($col) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if ($report['rows'] === []): ?>
                <tr><td colspan="<?= count($report['columns']) ?>" style="text-align: center; color: #5A6270;">Tidak ada data.</td></tr>
            <?php else: ?>
                <?php foreach ($report['rows'] as $row): ?>
                    <tr>
                        <?php foreach ($row as $cell): ?>
                            <td><?= is_float($cell) ? number_format($cell, 0, ',', '.') : esc((string) $cell) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="summary">
        <?php foreach ($report['summary'] as $k => $v): ?>
            <span style="margin-right: 16px;"><?= esc($k) ?>: <?= is_float($v) ? number_format($v, 0, ',', '.') : esc((string) $v) ?></span>
        <?php endforeach; ?>
    </div>
</body>
</html>
