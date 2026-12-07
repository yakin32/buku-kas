<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    header('Location: home.php');
    exit;
}

$status = $_GET['status'] ?? '';
$loginError = false;
$enteredUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $loginError = true;
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $enteredUsername = $username;

        if ($username !== '' && $password !== '') {
            $stmt = $conn->prepare("SELECT `id`, `username`, `password_hash`, `nama_lengkap`, `nama_usaha` FROM `users` WHERE `username` = ? LIMIT 1");
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['nama_usaha'] = $user['nama_usaha'];

                set_flash('success', 'Login berhasil! Selamat datang kembali, ' . $user['nama_lengkap'] . '.');
                header('Location: home.php');
                exit;
            }
        }

        // Flowchart: data sesuai? -> false -> data tidak sesuai -> coba login lagi?
        $loginError = true;
    }
}

$flash = get_flash();
$isFinished = ($status === 'selesai');
$isLogoutFinished = ($status === 'logout_selesai');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - BukuKas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <main class="auth-shell">
        <section class="auth-card">
            <div class="auth-brand">
                <span class="brand-mark">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M8 7h8"/><path d="M8 11h6"/></svg>
                </span>
                <div>
                    <div style="font-size: 1.2rem; font-weight: 800; letter-spacing: -0.02em;">BukuKas</div>
                    <div class="text-muted" style="font-size: 0.8rem;">Aplikasi Pencatatan Keuangan Harian</div>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($isFinished || $isLogoutFinished): ?>
                <div class="alert <?= $isLogoutFinished ? 'alert-success' : 'alert-info' ?>" role="status">
                    <div>
                        <strong><?= $isLogoutFinished ? 'Logout Berhasil — Selesai' : 'Sesi Login Selesai' ?></strong><br>
                        <span style="font-size: 0.84rem;">
                            <?= $isLogoutFinished
                                ? 'Anda telah keluar dari aplikasi BukuKas. Terima kasih telah mencatat keuangan Anda.'
                                : 'Anda memilih untuk tidak melanjutkan login. Halaman sesi telah diakhiri.' ?>
                        </span>
                    </div>
                </div>

                <a href="index.php" class="btn btn-primary btn-block">Masuk Kembali ke Halaman Login</a>
            <?php else: ?>
                <h1 style="margin: 0 0 0.35rem; font-size: 1.35rem; font-weight: 700;">Masuk ke Akun Anda</h1>
                <p class="text-muted" style="margin: 0 0 1.25rem; font-size: 0.88rem;">
                    Masukkan username dan password untuk membuka halaman menu BukuKas.
                </p>

                <?php if ($loginError): ?>
                    <div class="alert alert-danger" role="alert">
                        <div style="width: 100%;">
                            <strong>Data tidak sesuai!</strong>
                            <div style="margin-top: 0.2rem; font-size: 0.84rem;">
                                Username atau password tidak cocok. <strong>Coba login lagi?</strong>
                            </div>
                            <div style="display: flex; gap: 0.5rem; margin-top: 0.75rem; flex-wrap: wrap;">
                                <a href="index.php?retry=1" class="btn btn-primary btn-sm">Ya, Coba Login Lagi</a>
                                <a href="index.php?status=selesai" class="btn btn-outline btn-sm">Tidak (Selesai)</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <form action="index.php" method="POST" autocomplete="on">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="form-group">
                        <label for="username" class="form-label">Username</label>
                        <input
                            type="text"
                            class="form-control"
                            id="username"
                            name="username"
                            value="<?= e($enteredUsername) ?>"
                            placeholder="Masukkan username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-password-wrap">
                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                placeholder="Masukkan password"
                                required
                            >
                            <button
                                type="button"
                                class="toggle-password-btn"
                                data-toggle-password="password"
                                aria-label="Tampilkan atau sembunyikan password"
                            >
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
                </form>

                <div style="margin-top: 1.15rem; padding-top: 1rem; border-top: 1px solid var(--border); font-size: 0.78rem; color: var(--text-muted); text-align: center;">
                    Akun bawaan: <code>user1</code> / <code>user12345</code>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script src="assets/js/app.js"></script>
</body>
</html>
