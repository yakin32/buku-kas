<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user($conn);

$showConfirmFallback = (($_GET['confirm_logout'] ?? '') === '1');
$countIn = (int) ($conn->query("SELECT COUNT(*) AS total FROM `pemasukan`")->fetch_assoc()['total'] ?? 0);
$countOut = (int) ($conn->query("SELECT COUNT(*) AS total FROM `pengeluaran`")->fetch_assoc()['total'] ?? 0);

render_header('Profil & Keluar', 'profil', $user);
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Profil Pengguna</h1>
        <p class="page-subtitle">Kelola informasi akun dan opsi keluar dari aplikasi BukuKas.</p>
    </div>
    <a href="home.php" class="btn btn-outline btn-sm">&larr; Kembali ke Menu</a>
</div>

<div class="split-layout">
    <!-- Ringkasan Profil + Alur Flowchart: Keluar atau tidak? -->
    <section class="card">
        <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1.25rem;">
            <div class="avatar" style="width: 56px; height: 56px; font-size: 1.15rem;">
                <?= e(get_initials($user['nama_lengkap'])) ?>
            </div>
            <div>
                <h2 style="margin: 0; font-size: 1.18rem; font-weight: 700;"><?= e($user['nama_lengkap']) ?></h2>
                <div class="text-muted" style="font-size: 0.85rem;">@<?= e($user['username']) ?> &middot; <?= e($user['nama_usaha']) ?></div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.75rem; margin-bottom: 1.35rem;">
            <div style="padding: 0.85rem; border-radius: 12px; background: var(--surface-muted); border: 1px solid var(--border);">
                <div class="text-muted" style="font-size: 0.76rem; font-weight: 600;">Transaksi Masuk</div>
                <div style="font-size: 1.25rem; font-weight: 700; color: var(--income);"><?= $countIn ?></div>
            </div>
            <div style="padding: 0.85rem; border-radius: 12px; background: var(--surface-muted); border: 1px solid var(--border);">
                <div class="text-muted" style="font-size: 0.76rem; font-weight: 600;">Transaksi Keluar</div>
                <div style="font-size: 1.25rem; font-weight: 700; color: var(--expense);"><?= $countOut ?></div>
            </div>
        </div>

        <div style="padding: 1rem; border-radius: 12px; background: #fff1f2; border: 1px solid #fecdd3;">
            <h3 style="margin: 0 0 0.25rem; font-size: 1rem; color: var(--expense-text);">Keluar atau tidak?</h3>
            <p style="margin: 0 0 0.9rem; font-size: 0.84rem; color: var(--expense-text);">
                Pilih <strong>Tidak</strong> untuk kembali ke halaman menu, atau pilih <strong>Ya</strong> untuk melanjutkan ke konfirmasi logout.
            </p>
            <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
                <a href="home.php" class="btn btn-outline" style="flex: 1;">Tidak (Kembali ke Menu)</a>
                <button type="button" class="btn btn-expense" style="flex: 1;" data-open-logout-modal>
                    Ya, Keluar
                </button>
            </div>
        </div>
    </section>

    <!-- Pengaturan Profil & Keamanan -->
    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
        <section class="card">
            <h2 class="section-title" style="margin-bottom: 1rem;">Ubah Informasi Profil</h2>
            <form action="proses.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="update_profil">

                <div class="form-group">
                    <label for="username_view" class="form-label">Username</label>
                    <input type="text" id="username_view" class="form-control" value="<?= e($user['username']) ?>" disabled>
                </div>

                <div class="form-group">
                    <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" value="<?= e($user['nama_lengkap']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="nama_usaha" class="form-label">Nama Buku / Usaha</label>
                    <input type="text" id="nama_usaha" name="nama_usaha" class="form-control" value="<?= e($user['nama_usaha']) ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">Simpan Perubahan Profil</button>
            </form>
        </section>

        <section class="card">
            <h2 class="section-title" style="margin-bottom: 1rem;">Ganti Password</h2>
            <form action="proses.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="aksi" value="ubah_password">

                <div class="form-group">
                    <label for="password_lama" class="form-label">Password Lama</label>
                    <input type="password" id="password_lama" name="password_lama" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="password_baru" class="form-label">Password Baru (minimal 6 karakter)</label>
                    <input type="password" id="password_baru" name="password_baru" class="form-control" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="konfirmasi_password" class="form-label">Konfirmasi Password Baru</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" class="form-control" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-outline">Perbarui Password</button>
            </form>
        </section>
    </div>
</div>

<!-- Modal Konfirmasi Logout (Flowchart: ya -> konfirmasi logout -> selesai) -->
<div id="logoutConfirmModal" class="modal-backdrop <?= $showConfirmFallback ? 'open' : '' ?>" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle">
    <div class="modal-card">
        <div class="icon-box expense" style="margin-bottom: 0.85rem;">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
        </div>
        <h2 id="logoutModalTitle" style="margin: 0 0 0.35rem; font-size: 1.2rem; font-weight: 700;">Konfirmasi Logout</h2>
        <p class="text-muted" style="margin: 0 0 1.25rem; font-size: 0.9rem;">
            Apakah Anda yakin ingin keluar dari aplikasi BukuKas dan mengakhiri sesi saat ini?
        </p>

        <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <button type="button" class="btn btn-outline" style="flex: 1;" data-close-logout-modal>
                Tidak, Tetap Masuk
            </button>
            <form action="logout.php" method="POST" style="flex: 1;">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button type="submit" class="btn btn-expense btn-block">Ya, Logout Sekarang</button>
            </form>
        </div>
    </div>
</div>

<?php render_footer('profil'); ?>
