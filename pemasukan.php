<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user($conn);

$today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
$rows = $conn->query("SELECT `id`, `tanggal_pemasukan`, `sumber`, `keterangan`, `nominal` FROM `pemasukan` ORDER BY `tanggal_pemasukan` DESC, `id` DESC LIMIT 25")->fetch_all(MYSQLI_ASSOC);
$totalPemasukan = (float) ($conn->query("SELECT COALESCE(SUM(`nominal`), 0) AS total FROM `pemasukan`")->fetch_assoc()['total'] ?? 0);

render_header('Tambah Pemasukan', 'pemasukan', $user);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Tambah Pemasukan</h1>
        <p class="page-subtitle">Input tanggal, keterangan, dan jumlah pemasukan kas Anda.</p>
    </div>
    <a href="home.php" class="btn btn-outline btn-sm">&larr; Kembali ke Menu</a>
</div>

<div class="split-layout">
    <section class="card">
        <div class="section-header" style="margin-bottom: 1.15rem;">
            <h2 class="section-title">Form Input Pemasukan</h2>
            <span class="badge badge-income">Kas Masuk</span>
        </div>

        <form action="proses.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="tambah_pemasukan">

            <div class="form-group">
                <label for="tanggal" class="form-label">1. Tanggal</label>
                <input
                    type="date"
                    class="form-control"
                    id="tanggal"
                    name="tanggal"
                    value="<?= e($today) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="keterangan" class="form-label">2. Keterangan</label>
                <input
                    type="text"
                    class="form-control"
                    id="keterangan"
                    name="keterangan"
                    placeholder="Contoh: Penjualan harian, Gaji, Bonus, Tabungan"
                    maxlength="255"
                    required
                >
            </div>

            <div class="form-group">
                <label for="jumlah" class="form-label">3. Jumlah (Rp)</label>
                <input
                    type="number"
                    class="form-control"
                    id="jumlah"
                    name="jumlah"
                    min="1"
                    step="any"
                    placeholder="Masukkan nominal tanpa titik"
                    data-rupiah-input
                    data-rupiah-preview="previewPemasukan"
                    required
                >
                <div id="previewPemasukan" class="nominal-preview">Nominal: Rp 0</div>
                <div class="chip-row" aria-label="Pilih cepat nominal">
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="10000">+10rb</button>
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="50000">+50rb</button>
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="100000">+100rb</button>
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="500000">+500rb</button>
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="1000000">+1jt</button>
                </div>
            </div>

            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; margin-top: 1.25rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1;">Simpan Pemasukan</button>
                <a href="home.php" class="btn btn-outline">Kembali</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Daftar Pemasukan</h2>
                <p class="text-muted" style="margin: 0.15rem 0 0; font-size: 0.82rem;">
                    Total pemasukan tercatat: <strong class="text-income"><?= e(format_rupiah($totalPemasukan)) ?></strong>
                </p>
            </div>
            <a href="laporan.php?jenis=masuk" class="btn btn-outline btn-sm">Lihat di Laporan</a>
        </div>

        <?php if (empty($rows)): ?>
            <div class="empty-state">
                <strong>Belum ada data pemasukan</strong>
                <p>Gunakan form di samping untuk mencatat pemasukan baru.</p>
            </div>
        <?php else: ?>
            <div class="tx-desktop-table">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th class="text-right">Jumlah</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <?php $ket = trim((string) ($row['keterangan'] ?? '')) !== '' ? $row['keterangan'] : $row['sumber']; ?>
                                <tr>
                                    <td><?= e(format_tanggal_id($row['tanggal_pemasukan'])) ?></td>
                                    <td><?= e((string) $ket) ?></td>
                                    <td class="text-right text-income">+<?= e(format_rupiah($row['nominal'])) ?></td>
                                    <td class="text-right">
                                        <form action="proses.php" method="POST" onsubmit="return confirm('Hapus catatan pemasukan ini?');" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="aksi" value="hapus_pemasukan">
                                            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                            <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tx-mobile-list">
                <?php foreach ($rows as $row): ?>
                    <?php $ket = trim((string) ($row['keterangan'] ?? '')) !== '' ? $row['keterangan'] : $row['sumber']; ?>
                    <div class="tx-mobile-item">
                        <div>
                            <div style="font-weight: 600; font-size: 0.92rem;"><?= e((string) $ket) ?></div>
                            <div class="tx-mobile-meta"><?= e(format_tanggal_id($row['tanggal_pemasukan'])) ?></div>
                        </div>
                        <div class="text-right">
                            <div class="text-income" style="font-size: 0.92rem; margin-bottom: 0.35rem;">
                                +<?= e(format_rupiah($row['nominal'])) ?>
                            </div>
                            <form action="proses.php" method="POST" onsubmit="return confirm('Hapus catatan pemasukan ini?');" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aksi" value="hapus_pemasukan">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit" class="btn btn-danger-outline btn-sm">Hapus</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php render_footer('pemasukan'); ?>
