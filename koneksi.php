<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = '';
$dbName = 'buku_kas';

try {
    $conn = new mysqli($dbHost, $dbUser, $dbPass);
    $conn->set_charset('utf8mb4');
    $conn->query("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($dbName);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Koneksi Database Gagal - BukuKas</title>
        <style>
            body { font-family: system-ui, -apple-system, sans-serif; background: #f8fafc; color: #0f172a; display: grid; place-items: center; min-height: 100vh; margin: 0; padding: 1.5rem; }
            .box { max-width: 480px; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 1.75rem; box-shadow: 0 10px 30px rgba(15,23,42,.06); }
            h1 { font-size: 1.25rem; margin: 0 0 .5rem; color: #be123c; }
            p { margin: 0 0 .75rem; line-height: 1.55; color: #475569; font-size: .95rem; }
            code { background: #f1f5f9; padding: .15rem .4rem; border-radius: 6px; font-size: .85rem; }
        </style>
    </head>
    <body>
        <div class="box">
            <h1>Koneksi MySQL Gagal</h1>
            <p>Aplikasi tidak dapat terhubung ke database MySQL <code>buku_kas</code>. Pastikan modul <strong>MySQL</strong> pada <strong>XAMPP Control Panel</strong> sudah dijalankan (Start).</p>
            <p><small>Detail: <?= htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') ?></small></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

function init_database_schema(mysqli $conn): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }
    $initialized = true;

    $conn->query("
        CREATE TABLE IF NOT EXISTS `users` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `username` VARCHAR(50) NOT NULL,
            `password_hash` VARCHAR(255) NOT NULL,
            `nama_lengkap` VARCHAR(100) NOT NULL,
            `nama_usaha` VARCHAR(120) NOT NULL DEFAULT 'BukuKas Bu Novi',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_username` (`username`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `pemasukan` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `tanggal_pemasukan` DATE NOT NULL,
            `sumber` VARCHAR(200) NOT NULL DEFAULT 'Pemasukan',
            `keterangan` TEXT NULL,
            `nominal` DECIMAL(15,2) NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_pemasukan_tanggal` (`tanggal_pemasukan`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `pengeluaran` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `tanggal_pengeluaran` DATE NOT NULL,
            `keterangan` TEXT NOT NULL,
            `nominal` DECIMAL(15,2) NOT NULL,
            `kategori` VARCHAR(100) NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_pengeluaran_tanggal` (`tanggal_pengeluaran`),
            KEY `idx_pengeluaran_kategori` (`kategori`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Pastikan kolom & kolasi pada tabel pemasukan lama tetap kompatibel untuk UNION
    $tableStatus = $conn->query("SHOW TABLE STATUS LIKE 'pemasukan'")->fetch_assoc();
    if (($tableStatus['Collation'] ?? '') !== 'utf8mb4_unicode_ci') {
        $conn->query("ALTER TABLE `pemasukan` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    $colCheck = $conn->query("SHOW COLUMNS FROM `pemasukan` LIKE 'created_at'");
    if ($colCheck->num_rows === 0) {
        $conn->query("ALTER TABLE `pemasukan` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
    }

    $sumberCheck = $conn->query("SHOW COLUMNS FROM `pemasukan` LIKE 'sumber'");
    if ($sumberCheck->num_rows > 0) {
        $conn->query("ALTER TABLE `pemasukan` MODIFY COLUMN `sumber` VARCHAR(200) NOT NULL DEFAULT 'Pemasukan'");
    }

    // Seed akun default jika tabel users masih kosong
    $userCount = (int) $conn->query("SELECT COUNT(*) AS total FROM `users`")->fetch_assoc()['total'];
    if ($userCount === 0) {
        $defaultUser = 'user1';
        $defaultHash = password_hash('user12345', PASSWORD_DEFAULT);
        $defaultName = 'Bu Novi';
        $defaultBiz  = 'BukuKas Bu Novi';

        $stmt = $conn->prepare("INSERT INTO `users` (`username`, `password_hash`, `nama_lengkap`, `nama_usaha`) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssss', $defaultUser, $defaultHash, $defaultName, $defaultBiz);
        $stmt->execute();
        $stmt->close();
    }
}

init_database_schema($conn);
