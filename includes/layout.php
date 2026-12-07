<?php

function nav_icon(string $name): string
{
    $icons = [
        'book' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M8 7h8"/><path d="M8 11h6"/></svg>',
        'home' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>',
        'income' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v8"/><path d="M8 12h8"/></svg>',
        'expense' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/></svg>',
        'report' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><rect x="7" y="10" width="3" height="7" rx="1"/><rect x="12" y="6" width="3" height="11" rx="1"/><rect x="17" y="13" width="3" height="4" rx="1"/></svg>',
        'profile' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    ];
    return $icons[$name] ?? '';
}

function render_header(string $title, string $activePage, array $user): void
{
    $flash = get_flash();
    $initials = get_initials($user['nama_lengkap'] ?? 'Bu Novi');
    $namaUsaha = $user['nama_usaha'] ?? 'BukuKas';
    $namaLengkap = $user['nama_lengkap'] ?? 'Bu Novi';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - BukuKas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a href="home.php" class="brand">
                <span class="brand-mark"><?= nav_icon('book') ?></span>
                <span>
                    BukuKas
                    <span class="brand-sub"><?= e($namaUsaha) ?></span>
                </span>
            </a>

            <nav class="nav-links" aria-label="Menu Utama">
                <a href="home.php" class="nav-link <?= $activePage === 'home' ? 'active' : '' ?>"><?= nav_icon('home') ?> Menu</a>
                <a href="pemasukan.php" class="nav-link <?= $activePage === 'pemasukan' ? 'active' : '' ?>"><?= nav_icon('income') ?> Pemasukan</a>
                <a href="pengeluaran.php" class="nav-link <?= $activePage === 'pengeluaran' ? 'active' : '' ?>"><?= nav_icon('expense') ?> Pengeluaran</a>
                <a href="laporan.php" class="nav-link <?= $activePage === 'laporan' ? 'active' : '' ?>"><?= nav_icon('report') ?> Laporan</a>
            </nav>

            <a href="profil.php" class="topbar-user <?= $activePage === 'profil' ? 'active' : '' ?>" title="Profil <?= e($namaLengkap) ?>" aria-label="Buka halaman profil">
                <span class="avatar"><?= e($initials) ?></span>
            </a>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endif; ?>
    <?php
}

function render_footer(string $activePage): void
{
    ?>
        </div>
    </main>

    <nav class="bottom-nav" aria-label="Navigasi Mobile">
        <a href="home.php" class="bottom-nav-item <?= $activePage === 'home' ? 'active' : '' ?>">
            <?= nav_icon('home') ?>
            <span>Menu</span>
        </a>
        <a href="pemasukan.php" class="bottom-nav-item <?= $activePage === 'pemasukan' ? 'active' : '' ?>">
            <?= nav_icon('income') ?>
            <span>Masuk</span>
        </a>
        <a href="pengeluaran.php" class="bottom-nav-item <?= $activePage === 'pengeluaran' ? 'active' : '' ?>">
            <?= nav_icon('expense') ?>
            <span>Keluar</span>
        </a>
        <a href="laporan.php" class="bottom-nav-item <?= $activePage === 'laporan' ? 'active' : '' ?>">
            <?= nav_icon('report') ?>
            <span>Laporan</span>
        </a>
    </nav>

    <script src="assets/js/app.js"></script>
</body>
</html>
    <?php
}
