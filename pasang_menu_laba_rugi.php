<?php
/**
 * PROVESTA — pemindahan menu Laporan Laba Rugi ke Laporan Manajemen.
 * Jalankan satu kali: php pasang_menu_laba_rugi.php
 * Tidak memodifikasi controller, database, route atau jurnal.
 */

$root = __DIR__;
$target = $root . DIRECTORY_SEPARATOR . 'resources/views/provesta/layout.blade.php';

if (!is_file($target)) {
    fwrite(STDERR, "GAGAL: File layout tidak ditemukan di $target\nEkstrak ZIP ke folder utama PROVESTA (tempat file artisan berada).\n");
    exit(1);
}

$original = file_get_contents($target);
if ($original === false) {
    fwrite(STDERR, "GAGAL: Tidak bisa membaca layout.\n");
    exit(1);
}

$menu = '                <a class="navlink {{ request()->routeIs(\'provesta.reports.profit-loss\') ? \'active\' : \'\' }}" href="{{ route(\'provesta.reports.profit-loss\') }}">▥ &nbsp; Laporan Laba Rugi</a>';

// Hapus hanya link navigasi Laporan Laba Rugi, tidak menyentuh link lain.
// Mendukung versi menu satu baris dan multi baris.
$pattern = '~^[ \t]*<a\b(?=[^>]*\bhref\s*=\s*["\']\s*\{\{\s*route\(["\']provesta\.reports\.profit-loss["\']\)\s*\}\})[^>]*>\s*(?:<span\b[^>]*>.*?</span>\s*)*[^<]*Laporan Laba Rugi\s*(?:</span>\s*)?</a>[ \t]*\R?~miUs';
$clean = preg_replace($pattern, '', $original, -1, $removed);
if ($clean === null) {
    fwrite(STDERR, "GAGAL: Tidak bisa memproses menu lama.\n");
    exit(1);
}
// Fallback untuk pola dengan atribut href lebih dulu / pengaturan berbeda:
if ($removed === 0) {
    $simple = '~^[ \t]*<a\b[^>]*>[^\r\n]*Laporan Laba Rugi[^\r\n]*</a>[ \t]*\R?~mi';
    $clean = preg_replace($simple, '', $clean, -1, $removed);
}

// Tempatkan menu setelah judul Laporan Manajemen, sebelum Laporan Penjualan.
$heading = '~(<div\s+class=["\'][^"\']*\bnavheading\b[^"\']*["\'][^>]*>\s*Laporan Manajemen\s*</div>)~i';
if (preg_match($heading, $clean) !== 1) {
    fwrite(STDERR, "GAGAL: Judul 'Laporan Manajemen' tidak ditemukan. Layout tidak diubah.\n");
    exit(1);
}
$updated = preg_replace_callback($heading, static function ($m) use ($menu) {
    return $m[1] . "\n\n" . $menu;
}, $clean, 1);
if ($updated === null || substr_count($updated, "route('provesta.reports.profit-loss')") < 1) {
    fwrite(STDERR, "GAGAL: Menu baru gagal dipasang. Layout tidak diubah.\n");
    exit(1);
}

if ($updated === $original) {
    echo "Menu sudah berada pada posisi yang benar. Tidak ada perubahan.\n";
    exit(0);
}
$backup = $target . '.backup-laba-rugi-' . date('Ymd-His');
if (!copy($target, $backup)) {
    fwrite(STDERR, "GAGAL: Tidak bisa membuat backup layout. File tidak diubah.\n");
    exit(1);
}
if (file_put_contents($target, $updated, LOCK_EX) === false) {
    fwrite(STDERR, "GAGAL: Tidak bisa menyimpan layout. Backup: $backup\n");
    exit(1);
}

echo "BERHASIL: Menu Laporan Laba Rugi dipindahkan ke Laporan Manajemen.\n";
echo "BACKUP : $backup\n";
echo "LANJUT : php artisan view:clear\n";
