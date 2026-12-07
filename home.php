<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user($conn);

// Ringkasan saldo keseluruhan
$totalPemasukan = (float) ($conn->query("SELECT COALESCE(SUM(`nominal`), 0) AS total FROM `pemasukan`")->fetch_assoc()['total'] ?? 0);
$totalPengeluaran = (float) ($conn->query("SELECT COALESCE(SUM(`nominal`), 0) AS total FROM `pengeluaran`")->fetch_assoc()['total'] ?? 0);
$saldo = $totalPemasukan - $totalPengeluaran;

// 6 transaksi terbaru gabungan pemasukan & pengeluaran
$recentSql = "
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
    ORDER BY `tx`.`tanggal` DESC, `tx`.`created_at` DESC, `tx`.`id` DESC
    LIMIT 6
";
$recentTransactions = $conn->query($recentSql)->fetch_all(MYSQLI_ASSOC);

render_header('Halaman Menu', 'home', $user);
?>

<section class="hero-banner">
    <div class="hero-date">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
        <span><?= e(tanggal_hari_ini_id()) ?></span>
    </div>
    <h1 class="hero-title">Selamat Datang, <?= e($user['nama_lengkap']) ?>!</h1>
    <p class="hero-subtitle">
        Kelola pencatatan keuangan <strong><?= e($user['nama_usaha']) ?></strong> — catat pemasukan, pengeluaran, pantau laporan kas, dan kelola profil dengan cepat.
    </p>
</section>

<section class="grid-stats" aria-label="Ringkasan Keuangan">
    <div class="card stat-card">
        <div>
            <p class="stat-label">Total Pemasukan</p>
            <p class="stat-value text-income"><?= e(format_rupiah($totalPemasukan)) ?></p>
            <p class="stat-sub">Akumulasi seluruh kas masuk</p>
        </div>
        <div class="icon-box income">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
        </div>
    </div>

    <div class="card stat-card">
        <div>
            <p class="stat-label">Total Pengeluaran</p>
            <p class="stat-value text-expense"><?= e(format_rupiah($totalPengeluaran)) ?></p>
            <p class="stat-sub">Akumulasi seluruh kas keluar</p>
        </div>
        <div class="icon-box expense">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/><polyline points="17 18 23 18 23 12"/></svg>
        </div>
    </div>

    <div class="card stat-card">
        <div>
            <p class="stat-label">Saldo Kas</p>
            <p class="stat-value" style="color: <?= $saldo >= 0 ? 'var(--accent)' : 'var(--expense)' ?>;">
                <?= e(format_rupiah($saldo)) ?>
            </p>
            <p class="stat-sub"><?= $saldo >= 0 ? 'Kondisi kas surplus' : 'Pengeluaran melebihi pemasukan' ?></p>
        </div>
        <div class="icon-box balance">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
        </div>
    </div>
</section>

<div class="section-header">
    <h2 class="section-title">Pilih Menu</h2>
</div>

<section class="grid-menu" aria-label="Pilih Menu Utama">
    <a href="pemasukan.php" class="menu-card income">
        <div>
            <div class="icon-box income"><?= nav_icon('income') ?></div>
            <h3>Tambah Pemasukan</h3>
            <p>Catat tanggal, keterangan, dan jumlah uang masuk ke buku kas.</p>
        </div>
        <span class="menu-card-cta">Input Pemasukan &rarr;</span>
    </a>

    <a href="pengeluaran.php" class="menu-card expense">
        <div>
            <div class="icon-box expense"><?= nav_icon('expense') ?></div>
            <h3>Pengeluaran</h3>
            <p>Catat tanggal, keterangan, jumlah, dan kategori biaya keluar.</p>
        </div>
        <span class="menu-card-cta">Input Pengeluaran &rarr;</span>
    </a>

    <a href="laporan.php" class="menu-card report">
        <div>
            <div class="icon-box balance"><?= nav_icon('report') ?></div>
            <h3>Laporan</h3>
            <p>Lihat laporan harian, mingguan, bulanan, hingga tahunan &amp; saldo.</p>
        </div>
        <span class="menu-card-cta">Lihat Laporan &rarr;</span>
    </a>

</section>

<section class="card">
    <div class="section-header">
        <h2 class="section-title">Riwayat Transaksi Terbaru</h2>
        <a href="laporan.php" class="btn btn-outline btn-sm">Lihat Semua Laporan</a>
    </div>

    <?php if (empty($recentTransactions)): ?>
        <div class="empty-state">
            <strong>Belum ada transaksi tercatat</strong>
            <p>Mulai catat transaksi pertama Anda melalui menu Tambah Pemasukan atau Pengeluaran.</p>
        </div>
    <?php else: ?>
        <div class="tx-desktop-table">
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jenis</th>
                            <th>Keterangan</th>
                            <th>Kategori</th>
                            <th class="text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTransactions as $tx): ?>
                            <?php $isIncome = ($tx['jenis'] === 'masuk'); ?>
                            <tr>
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
            <?php foreach ($recentTransactions as $tx): ?>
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

<?php render_footer('home'); ?>
