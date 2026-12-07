<?php

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function format_rupiah(float|int|string $amount): string
{
    $num = (float) $amount;
    $prefix = $num < 0 ? '-Rp ' : 'Rp ';
    return $prefix . number_format(abs($num), 0, ',', '.');
}

function format_tanggal_id(?string $dateStr): string
{
    if (empty($dateStr) || $dateStr === '0000-00-00') {
        return '-';
    }

    $dt = DateTimeImmutable::createFromFormat('Y-m-d', substr($dateStr, 0, 10));
    if (!$dt) {
        return $dateStr;
    }

    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    return $dt->format('d') . ' ' . ($bulan[(int) $dt->format('n')] ?? $dt->format('M')) . ' ' . $dt->format('Y');
}

function tanggal_hari_ini_id(): string
{
    $hari = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu',
    ];
    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $namaHari = $hari[$now->format('l')] ?? $now->format('l');
    $namaBulan = $bulan[(int) $now->format('n')] ?? $now->format('F');
    return "{$namaHari}, " . $now->format('d') . " {$namaBulan} " . $now->format('Y');
}

function get_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
    }
    return $initials !== '' ? $initials : 'BK';
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function expense_categories(): array
{
    return [
        'Belanja / Bahan Baku',
        'Operasional',
        'Transportasi',
        'Listrik, Air & Internet',
        'Gaji / Upah',
        'Perawatan & Peralatan',
        'Konsumsi',
        'Lainnya',
    ];
}
