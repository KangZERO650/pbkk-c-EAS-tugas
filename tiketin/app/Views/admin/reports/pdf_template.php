<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= esc($report['title']) ?></title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #0F172A; }
        h1 { color: #123B72; font-size: 16px; margin: 0 0 4px; }
        .meta { color: #64748B; font-size: 9px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th { background: #123B72; color: #FFFFFF; padding: 6px 8px; text-align: left; font-size: 9.5px; }
        td { border-bottom: 1px solid #CBD5E1; padding: 5px 8px; }
        tr:nth-child(even) td { background: #F8FAFC; }
        .summary { margin-top: 12px; padding: 8px 10px; background: #EFF6FF; border: 1px solid #BFDBFE; font-weight: bold; }
    </style>
</head>
<body>
    <h1>TIKETIN — <?= esc($report['title']) ?></h1>
    <div class="meta">Dicetak pada: <?= esc($generatedAt) ?></div>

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
                <tr><td colspan="<?= count($report['columns']) ?>" style="text-align: center; color: #64748B;">Tidak ada data.</td></tr>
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
