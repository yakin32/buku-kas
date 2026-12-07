<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user($conn);

$today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
$categories = expense_categories();
$rows = $conn->query("SELECT `id`, `tanggal_pengeluaran`, `keterangan`, `nominal`, `kategori` FROM `pengeluaran` ORDER BY `tanggal_pengeluaran` DESC, `id` DESC LIMIT 25")->fetch_all(MYSQLI_ASSOC);
$totalPengeluaran = (float) ($conn->query("SELECT COALESCE(SUM(`nominal`), 0) AS total FROM `pengeluaran`")->fetch_assoc()['total'] ?? 0);

render_header('Pengeluaran', 'pengeluaran', $user);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Pengeluaran</h1>
        <p class="page-subtitle">Input tanggal, keterangan, jumlah, dan kategori pengeluaran kas.</p>
    </div>
    <a href="home.php" class="btn btn-outline btn-sm">&larr; Kembali ke Menu</a>
</div>

<div class="split-layout">
    <section class="card">
        <div class="section-header" style="margin-bottom: 1.15rem;">
            <h2 class="section-title">Form Input Pengeluaran</h2>
            <span class="badge badge-expense">Kas Keluar</span>
        </div>

        <form action="proses.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="aksi" value="tambah_pengeluaran">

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
                    placeholder="Contoh: Beli bahan baku, bayar listrik, ongkos kirim"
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
                    data-rupiah-preview="previewPengeluaran"
                    required
                >
                <div id="previewPengeluaran" class="nominal-preview" style="color: var(--expense);">Nominal: Rp 0</div>
                <div class="chip-row" aria-label="Pilih cepat nominal">
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="10000">+10rb</button>
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="25000">+25rb</button>
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="50000">+50rb</button>
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="100000">+100rb</button>
                    <button type="button" class="chip-btn" data-target-input="jumlah" data-add-amount="500000">+500rb</button>
                </div>
            </div>

            <div class="form-group">
                <label for="kategori" class="form-label">4. Kategori</label>
                <select class="form-control" id="kategori" name="kategori" required>
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" id="kategoriCustomWrap" style="display: none;">
                <label for="kategori_custom" class="form-label">Nama Kategori Khusus (Opsional)</label>
                <input
                    type="text"
                    class="form-control"
                    id="kategori_custom"
                    name="kategori_custom"
                    placeholder="Tulis nama kategori lain jika perlu"
                    maxlength="80"
                >
            </div>

            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap; margin-top: 1.25rem;">
                <button type="submit" class="btn btn-expense" style="flex: 1;">Simpan Pengeluaran</button>
                <a href="home.php" class="btn btn-outline">Kembali</a>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Daftar Pengeluaran</h2>
                <p class="text-muted" style="margin: 0.15rem 0 0; font-size: 0.82rem;">
                    Total pengeluaran tercatat: <strong class="text-expense"><?= e(format_rupiah($totalPengeluaran)) ?></strong>
                </p>
            </div>
            <a href="laporan.php?jenis=keluar" class="btn btn-outline btn-sm">Lihat di Laporan</a>
        </div>

        <?php if (empty($rows)): ?>
            <div class="empty-state">
                <strong>Belum ada data pengeluaran</strong>
                <p>Gunakan form di samping untuk mencatat pengeluaran baru.</p>
            </div>
        <?php else: ?>
            <div class="tx-desktop-table">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th>Kategori</th>
                                <th class="text-right">Jumlah</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <td><?= e(format_tanggal_id($row['tanggal_pengeluaran'])) ?></td>
                                    <td><?= e((string) $row['keterangan']) ?></td>
                                    <td><span class="badge badge-neutral"><?= e((string) $row['kategori']) ?></span></td>
                                    <td class="text-right text-expense">-<?= e(format_rupiah($row['nominal'])) ?></td>
                                    <td class="text-right">
                                        <form action="proses.php" method="POST" onsubmit="return confirm('Hapus catatan pengeluaran ini?');" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="aksi" value="hapus_pengeluaran">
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
                    <div class="tx-mobile-item">
                        <div>
                            <div style="font-weight: 600; font-size: 0.92rem;"><?= e((string) $row['keterangan']) ?></div>
                            <div class="tx-mobile-meta">
                                <?= e(format_tanggal_id($row['tanggal_pengeluaran'])) ?> &middot; <?= e((string) $row['kategori']) ?>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-expense" style="font-size: 0.92rem; margin-bottom: 0.35rem;">
                                -<?= e(format_rupiah($row['nominal'])) ?>
                            </div>
                            <form action="proses.php" method="POST" onsubmit="return confirm('Hapus catatan pengeluaran ini?');" style="display: inline;">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="aksi" value="hapus_pengeluaran">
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

<?php render_footer('pengeluaran'); ?>
