<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user($conn);

$tz = new DateTimeZone('Asia/Jakarta');
$now = new DateTimeImmutable('now', $tz);

$periode = $_GET['periode'] ?? 'bulanan';
$allowedPeriode = ['harian', 'mingguan', 'bulanan', 'tahunan', 'semua'];
if (!in_array($periode, $allowedPeriode, true)) {
    $periode = 'bulanan';
}

$jenisFilter = $_GET['jenis'] ?? 'semua';
if (!in_array($jenisFilter, ['semua', 'masuk', 'keluar'], true)) {
    $jenisFilter = 'semua';
}

$search = trim($_GET['q'] ?? '');

// Referensi tanggal/bulan/tahun sesuai periode
$refTanggal = $_GET['tanggal'] ?? $now->format('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $refTanggal)) {
    $refTanggal = $now->format('Y-m-d');
}

$refBulan = $_GET['bulan'] ?? $now->format('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $refBulan)) {
    $refBulan = $now->format('Y-m');
}

$refTahun = (int) ($_GET['tahun'] ?? $now->format('Y'));
if ($refTahun < 2000 || $refTahun > 2100) {
    $refTahun = (int) $now->format('Y');
}

$startDate = null;
$endDate = null;
$periodeLabel = '';

switch ($periode) {
    case 'harian':
        $startDate = $refTanggal;
        $endDate = $refTanggal;
        $periodeLabel = 'Harian (' . format_tanggal_id($refTanggal) . ')';
        break;

    case 'mingguan':
        $refDt = DateTimeImmutable::createFromFormat('Y-m-d', $refTanggal, $tz) ?: $now;
        $monday = $refDt->modify('monday this week');
        $sunday = $monday->modify('+6 days');
        $startDate = $monday->format('Y-m-d');
        $endDate = $sunday->format('Y-m-d');
        $periodeLabel = 'Mingguan (' . format_tanggal_id($startDate) . ' - ' . format_tanggal_id($endDate) . ')';
        break;

    case 'bulanan':
        $monthDt = DateTimeImmutable::createFromFormat('Y-m-d', $refBulan . '-01', $tz) ?: $now->modify('first day of this month');
        $startDate = $monthDt->format('Y-m-01');
        $endDate = $monthDt->format('Y-m-t');
        $bulanNama = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $periodeLabel = 'Bulanan (' . ($bulanNama[(int) $monthDt->format('n')] ?? $monthDt->format('F')) . ' ' . $monthDt->format('Y') . ')';
        break;

    case 'tahunan':
        $startDate = sprintf('%04d-01-01', $refTahun);
        $endDate = sprintf('%04d-12-31', $refTahun);
        $periodeLabel = 'Tahunan (' . $refTahun . ')';
        break;

    case 'semua':
        $periodeLabel = 'Seluruh Riwayat';
        break;
}

// 1 & 2. Hitung Total Pemasukan & Total Pengeluaran pada periode terpilih
if ($startDate !== null && $endDate !== null) {
    $stmtIn = $conn->prepare("SELECT COALESCE(SUM(`nominal`), 0) AS total FROM `pemasukan` WHERE `tanggal_pemasukan` BETWEEN ? AND ?");
    $stmtIn->bind_param('ss', $startDate, $endDate);
    $stmtIn->execute();
    $totalPemasukan = (float) ($stmtIn->get_result()->fetch_assoc()['total'] ?? 0);
    $stmtIn->close();

    $stmtOut = $conn->prepare("SELECT COALESCE(SUM(`nominal`), 0) AS total FROM `pengeluaran` WHERE `tanggal_pengeluaran` BETWEEN ? AND ?");
    $stmtOut->bind_param('ss', $startDate, $endDate);
    $stmtOut->execute();
    $totalPengeluaran = (float) ($stmtOut->get_result()->fetch_assoc()['total'] ?? 0);
    $stmtOut->close();

    $stmtCat = $conn->prepare("SELECT `kategori`, COALESCE(SUM(`nominal`), 0) AS total FROM `pengeluaran` WHERE `tanggal_pengeluaran` BETWEEN ? AND ? GROUP BY `kategori` ORDER BY total DESC");
    $stmtCat->bind_param('ss', $startDate, $endDate);
    $stmtCat->execute();
    $kategoriBreakdown = $stmtCat->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmtCat->close();
} else {
    $totalPemasukan = (float) ($conn->query("SELECT COALESCE(SUM(`nominal`), 0) AS total FROM `pemasukan`")->fetch_assoc()['total'] ?? 0);
    $totalPengeluaran = (float) ($conn->query("SELECT COALESCE(SUM(`nominal`), 0) AS total FROM `pengeluaran`")->fetch_assoc()['total'] ?? 0);
    $kategoriBreakdown = $conn->query("SELECT `kategori`, COALESCE(SUM(`nominal`), 0) AS total FROM `pengeluaran` GROUP BY `kategori` ORDER BY total DESC")->fetch_all(MYSQLI_ASSOC);
}

// 3. Hitung Saldo
$saldo = $totalPemasukan - $totalPengeluaran;

// 4. Riwayat Transaksi sesuai periode + filter jenis + pencarian
$whereParts = [];
$params = [];
$types = '';

if ($startDate !== null && $endDate !== null) {
    $whereParts[] = "`tx`.`tanggal` BETWEEN ? AND ?";
    $params[] = $startDate;
    $params[] = $endDate;
    $types .= 'ss';
}

if ($jenisFilter !== 'semua') {
    $whereParts[] = "`tx`.`jenis` = ?";
    $params[] = $jenisFilter;
    $types .= 's';
}

if ($search !== '') {
    $whereParts[] = "(`tx`.`keterangan` LIKE ? OR `tx`.`kategori` LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}

$whereSql = empty($whereParts) ? '' : 'WHERE ' . implode(' AND ', $whereParts);

$txSql = "
    SELECT * FROM (
        SELECT
            `id`,
            'masuk' AS `jenis`,
            `tanggal_pemasukan` AS `tanggal`,
            COALESCE(NULLIF(`keterangan`, ''), `sumber`) AS `keterangan`,
            'Pemasukan' AS `kategori`,
            `nominal`,
            `created_at`
        FROM `pemasukan`
        UNION ALL
        SELECT
            `id`,
            'keluar' AS `jenis`,
            `tanggal_pengeluaran` AS `tanggal`,
            `keterangan`,
            `kategori`,
            `nominal`,
            `created_at`
        FROM `pengeluaran`
    ) AS `tx`
    {$whereSql}
    ORDER BY `tx`.`tanggal` DESC, `tx`.`created_at` DESC, `tx`.`id` DESC
";

$stmtTx = $conn->prepare($txSql);
if ($types !== '') {
    $stmtTx->bind_param($types, ...$params);
}
$stmtTx->execute();
$transactions = $stmtTx->get_result()->fetch_all(MYSQLI_ASSOC);
$stmtTx->close();

// Export CSV jika diminta
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_bukukas_' . $periode . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['No', 'Tanggal', 'Jenis', 'Keterangan', 'Kategori', 'Nominal']);
    foreach ($transactions as $idx => $tx) {
        fputcsv($out, [
            $idx + 1,
            $tx['tanggal'],
            $tx['jenis'] === 'masuk' ? 'Pemasukan' : 'Pengeluaran',
            $tx['keterangan'],
            $tx['kategori'],
            $tx['nominal'],
        ]);
    }
    fclose($out);
    exit;
}

$totalVolume = $totalPemasukan + $totalPengeluaran;
$incomePct = $totalVolume > 0 ? round(($totalPemasukan / $totalVolume) * 100, 1) : 50;
$expensePct = $totalVolume > 0 ? round(100 - $incomePct, 1) : 50;

render_header('Laporan Keuangan', 'laporan', $user);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Laporan Keuangan</h1>
        <p class="page-subtitle">Periode aktif: <strong><?= e($periodeLabel) ?></strong></p>
    </div>
   
</div>

<!-- Pilih Periode (Harian / Mingguan / Bulanan / Tahunan) -->
<section class="card no-print" style="margin-bottom: 1.5rem;">
    <div class="filter-bar" style="margin-bottom: 1rem;">
        <div>
            <div class="form-label" style="margin-bottom: 0.45rem;">Pilih Periode</div>
            <div class="period-tabs" role="tablist" aria-label="Pilih periode laporan">
                <a href="?periode=harian&tanggal=<?= e($refTanggal) ?>" class="period-tab <?= $periode === 'harian' ? 'active' : '' ?>">Harian</a>
                <a href="?periode=mingguan&tanggal=<?= e($refTanggal) ?>" class="period-tab <?= $periode === 'mingguan' ? 'active' : '' ?>">Mingguan</a>
                <a href="?periode=bulanan&bulan=<?= e($refBulan) ?>" class="period-tab <?= $periode === 'bulanan' ? 'active' : '' ?>">Bulanan</a>
                <a href="?periode=tahunan&tahun=<?= (int) $refTahun ?>" class="period-tab <?= $periode === 'tahunan' ? 'active' : '' ?>">Tahunan</a>
            </div>
        </div>

        <a href="?periode=semua" class="btn btn-outline btn-sm <?= $periode === 'semua' ? 'active' : '' ?>">
            Tampilkan Semua Data
        </a>
    </div>

    <form method="GET" action="laporan.php" class="filter-controls">
        <input type="hidden" name="periode" value="<?= e($periode) ?>">

        <?php if ($periode === 'harian' || $periode === 'mingguan'): ?>
            <div>
                <label for="tanggal" class="form-label"><?= $periode === 'harian' ? 'Tanggal' : 'Tanggal dalam Minggu' ?></label>
                <input type="date" id="tanggal" name="tanggal" class="form-control" value="<?= e($refTanggal) ?>">
            </div>
        <?php elseif ($periode === 'bulanan'): ?>
            <div>
                <label for="bulan" class="form-label">Bulan</label>
                <input type="month" id="bulan" name="bulan" class="form-control" value="<?= e($refBulan) ?>">
            </div>
        <?php elseif ($periode === 'tahunan'): ?>
            <div>
                <label for="tahun" class="form-label">Tahun</label>
                <input type="number" id="tahun" name="tahun" min="2000" max="2100" class="form-control" value="<?= (int) $refTahun ?>" style="width: 110px;">
            </div>
        <?php endif; ?>

        <div>
            <label for="jenis" class="form-label">Jenis Transaksi</label>
            <select id="jenis" name="jenis" class="form-control">
                <option value="semua" <?= $jenisFilter === 'semua' ? 'selected' : '' ?>>Semua</option>
                <option value="masuk" <?= $jenisFilter === 'masuk' ? 'selected' : '' ?>>Pemasukan</option>
                <option value="keluar" <?= $jenisFilter === 'keluar' ? 'selected' : '' ?>>Pengeluaran</option>
            </select>
        </div>

        <div style="flex: 1; min-width: 180px;">
            <label for="q" class="form-label">Cari Keterangan / Kategori</label>
            <input type="text" id="q" name="q" class="form-control" value="<?= e($search) ?>" placeholder="Cari kata kunci...">
        </div>

        <button type="submit" class="btn btn-primary">Terapkan</button>
    </form>
</section>

<!-- 1. Total Pengeluaran, 2. Total Pemasukan, 3. Saldo -->
<section class="grid-stats" aria-label="Ringkasan Laporan Periode">
    <div class="card stat-card">
        <div>
            <p class="stat-label">1. Total Pengeluaran</p>
            <p class="stat-value text-expense"><?= e(format_rupiah($totalPengeluaran)) ?></p>
            <p class="stat-sub">Pada periode terpilih</p>
        </div>
        <div class="icon-box expense"><?= nav_icon('expense') ?></div>
    </div>

    <div class="card stat-card">
        <div>
            <p class="stat-label">2. Total Pemasukan</p>
            <p class="stat-value text-income"><?= e(format_rupiah($totalPemasukan)) ?></p>
            <p class="stat-sub">Pada periode terpilih</p>
        </div>
        <div class="icon-box income"><?= nav_icon('income') ?></div>
    </div>

    <div class="card stat-card">
        <div>
            <p class="stat-label">3. Saldo</p>
            <p class="stat-value" style="color: <?= $saldo >= 0 ? 'var(--accent)' : 'var(--expense)' ?>;">
                <?= e(format_rupiah($saldo)) ?>
            </p>
            <p class="stat-sub">Pemasukan dikurangi pengeluaran</p>
        </div>
        <div class="icon-box balance"><?= nav_icon('report') ?></div>
    </div>
</section>

<!-- Rasio Arus Kas & Kategori Pengeluaran -->
<section class="card" style="margin-bottom: 1.5rem;">
    <div class="section-header" style="margin-bottom: 0.4rem;">
        <h2 class="section-title">Proporsi Arus Kas</h2>
        <span class="text-muted" style="font-size: 0.82rem;">
            Masuk <?= e((string) $incomePct) ?>% &middot; Keluar <?= e((string) $expensePct) ?>%
        </span>
    </div>
    <div class="ratio-bar" aria-hidden="true">
        <div class="ratio-income" style="width: <?= e((string) $incomePct) ?>%;"></div>
        <div class="ratio-expense" style="width: <?= e((string) $expensePct) ?>%;"></div>
    </div>

    <?php if (!empty($kategoriBreakdown)): ?>
        <div style="margin-top: 1rem; padding-top: 0.9rem; border-top: 1px solid var(--border);">
            <div style="font-size: 0.82rem; font-weight: 700; color: var(--text-muted); margin-bottom: 0.55rem;">
                Ringkasan Pengeluaran per Kategori
            </div>
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                <?php foreach ($kategoriBreakdown as $kat): ?>
                    <span class="badge badge-neutral" style="padding: 0.35rem 0.7rem;">
                        <?= e($kat['kategori']) ?>: <strong class="text-expense"><?= e(format_rupiah($kat['total'])) ?></strong>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<!-- 4. Riwayat Transaksi -->
<section class="card">
    <div class="section-header">
        <div>
            <h2 class="section-title">4. Riwayat Transaksi</h2>
            <p class="text-muted" style="margin: 0.15rem 0 0; font-size: 0.82rem;">
                Menampilkan <?= count($transactions) ?> transaksi untuk periode <strong><?= e($periodeLabel) ?></strong>
            </p>
        </div>
        <a href="home.php" class="btn btn-outline btn-sm no-print">Kembali ke Menu</a>
    </div>

    <?php if (empty($transactions)): ?>
        <div class="empty-state">
            <strong>Tidak ada riwayat transaksi pada periode ini</strong>
            <p>Coba ubah periode (Harian / Mingguan / Bulanan / Tahunan) atau pilih "Tampilkan Semua Data".</p>
        </div>
    <?php else: ?>
        <div class="tx-desktop-table">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th>Kategori</th>
                            <th class="text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $index => $tx): ?>
                            <?php $isIncome = ($tx['jenis'] === 'masuk'); ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= e(format_tanggal_id($tx['tanggal'])) ?></td>
                                <td>
                                    <span class="badge <?= $isIncome ? 'badge-income' : 'badge-expense' ?>">
                                        <?= $isIncome ? 'Pemasukan' : 'Pengeluaran' ?>
                                    </span>
                                </td>
                                <td><?= e((string) $tx['keterangan']) ?></td>
                                <td><span class="badge badge-neutral"><?= e((string) $tx['kategori']) ?></span></td>
                                <td class="text-right <?= $isIncome ? 'text-income' : 'text-expense' ?>">
                                    <?= $isIncome ? '+' : '-' ?><?= e(format_rupiah($tx['nominal'])) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tx-mobile-list">
            <?php foreach ($transactions as $tx): ?>
                <?php $isIncome = ($tx['jenis'] === 'masuk'); ?>
                <div class="tx-mobile-item">
                    <div>
                        <div style="font-weight: 600; font-size: 0.92rem;"><?= e((string) $tx['keterangan']) ?></div>
                        <div class="tx-mobile-meta">
                            <?= e(format_tanggal_id($tx['tanggal'])) ?> &middot; <?= e((string) $tx['kategori']) ?>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="<?= $isIncome ? 'text-income' : 'text-expense' ?>" style="font-size: 0.92rem;">
                            <?= $isIncome ? '+' : '-' ?><?= e(format_rupiah($tx['nominal'])) ?>
                        </div>
                        <span class="badge <?= $isIncome ? 'badge-income' : 'badge-expense' ?>" style="margin-top: 0.25rem;">
                            <?= $isIncome ? 'Masuk' : 'Keluar' ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php render_footer('laporan'); ?>
