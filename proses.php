<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: home.php');
    exit;
}

if (!verify_csrf($_POST['csrf_token'] ?? null)) {
    set_flash('danger', 'Sesi formulir tidak valid. Silakan coba lagi.');
    header('Location: home.php');
    exit;
}

$aksi = $_POST['aksi'] ?? '';

switch ($aksi) {
    case 'tambah_pemasukan':
        $tanggal    = trim($_POST['tanggal'] ?? '');
        $keterangan = trim($_POST['keterangan'] ?? '');
        $jumlahRaw  = str_replace(['.', ',', ' '], ['', '.', ''], trim($_POST['jumlah'] ?? '0'));
        $jumlah     = (float) $jumlahRaw;

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $keterangan === '' || $jumlah <= 0) {
            set_flash('danger', 'Mohon isi tanggal, keterangan, dan jumlah pemasukan dengan benar.');
            header('Location: pemasukan.php');
            exit;
        }

        $sumber = 'Pemasukan';
        $stmt = $conn->prepare("INSERT INTO `pemasukan` (`tanggal_pemasukan`, `sumber`, `keterangan`, `nominal`) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('sssd', $tanggal, $sumber, $keterangan, $jumlah);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Pemasukan sebesar ' . format_rupiah($jumlah) . ' berhasil disimpan.');
        header('Location: pemasukan.php');
        exit;

    case 'hapus_pemasukan':
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM `pemasukan` WHERE `id` = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Data pemasukan berhasil dihapus.');
        }
        header('Location: pemasukan.php');
        exit;

    case 'tambah_pengeluaran':
        $tanggal        = trim($_POST['tanggal'] ?? '');
        $keterangan     = trim($_POST['keterangan'] ?? '');
        $jumlahRaw      = str_replace(['.', ',', ' '], ['', '.', ''], trim($_POST['jumlah'] ?? '0'));
        $jumlah         = (float) $jumlahRaw;
        $kategori       = trim($_POST['kategori'] ?? '');
        $kategoriCustom = trim($_POST['kategori_custom'] ?? '');

        if ($kategori === 'Lainnya' && $kategoriCustom !== '') {
            $kategori = $kategoriCustom;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) || $keterangan === '' || $jumlah <= 0 || $kategori === '') {
            set_flash('danger', 'Mohon isi tanggal, keterangan, jumlah, dan kategori pengeluaran dengan benar.');
            header('Location: pengeluaran.php');
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO `pengeluaran` (`tanggal_pengeluaran`, `keterangan`, `nominal`, `kategori`) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssds', $tanggal, $keterangan, $jumlah, $kategori);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Pengeluaran sebesar ' . format_rupiah($jumlah) . ' berhasil disimpan.');
        header('Location: pengeluaran.php');
        exit;

    case 'hapus_pengeluaran':
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("DELETE FROM `pengeluaran` WHERE `id` = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Data pengeluaran berhasil dihapus.');
        }
        header('Location: pengeluaran.php');
        exit;

    case 'update_profil':
        $userId      = (int) $_SESSION['user_id'];
        $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
        $namaUsaha   = trim($_POST['nama_usaha'] ?? '');

        if ($namaLengkap === '' || $namaUsaha === '') {
            set_flash('danger', 'Nama lengkap dan nama usaha tidak boleh kosong.');
            header('Location: profil.php');
            exit;
        }

        $stmt = $conn->prepare("UPDATE `users` SET `nama_lengkap` = ?, `nama_usaha` = ? WHERE `id` = ?");
        $stmt->bind_param('ssi', $namaLengkap, $namaUsaha, $userId);
        $stmt->execute();
        $stmt->close();

        $_SESSION['nama_lengkap'] = $namaLengkap;
        $_SESSION['nama_usaha']   = $namaUsaha;

        set_flash('success', 'Informasi profil berhasil diperbarui.');
        header('Location: profil.php');
        exit;

    case 'ubah_password':
        $userId       = (int) $_SESSION['user_id'];
        $passwordLama = (string) ($_POST['password_lama'] ?? '');
        $passwordBaru = (string) ($_POST['password_baru'] ?? '');
        $konfirmasi   = (string) ($_POST['konfirmasi_password'] ?? '');

        if ($passwordLama === '' || strlen($passwordBaru) < 6 || $passwordBaru !== $konfirmasi) {
            set_flash('danger', 'Password baru minimal 6 karakter dan konfirmasi harus cocok.');
            header('Location: profil.php');
            exit;
        }

        $stmt = $conn->prepare("SELECT `password_hash` FROM `users` WHERE `id` = ? LIMIT 1");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row || !password_verify($passwordLama, $row['password_hash'])) {
            set_flash('danger', 'Password lama tidak sesuai.');
            header('Location: profil.php');
            exit;
        }

        $newHash = password_hash($passwordBaru, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE `users` SET `password_hash` = ? WHERE `id` = ?");
        $stmt->bind_param('si', $newHash, $userId);
        $stmt->execute();
        $stmt->close();

        set_flash('success', 'Password akun berhasil diubah.');
        header('Location: profil.php');
        exit;

    default:
        set_flash('warning', 'Aksi tidak dikenali.');
        header('Location: home.php');
        exit;
}
