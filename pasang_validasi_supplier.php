<?php
/**
 * Patch aman validasi Supplier PROVESTA.
 * Jalankan dari root project: php pasang_validasi_supplier.php
 * Membuat backup, tidak memodifikasi database dan tidak menimpa file tampilan.
 */
declare(strict_types=1);

$root = getcwd();
$targets = [
    'controller' => $root . '/app/Http/Controllers/ProvestaSupplierPurchaseController.php',
    'create' => $root . '/resources/views/provesta/rev7/suppliers.blade.php',
    'edit' => $root . '/resources/views/provesta/rev7/supplier-edit.blade.php',
];
foreach ($targets as $type => $path) {
    if (!is_file($path)) {
        fwrite(STDERR, "GAGAL: file $type tidak ditemukan: $path\nTidak ada file yang diubah.\n");
        exit(1);
    }
}

$contents = [];
$changed = [];
foreach ($targets as $type => $path) {
    $original = file_get_contents($path);
    if ($original === false) { fwrite(STDERR, "Tidak dapat membaca $path\n"); exit(1); }
    $updated = $original;

    if ($type === 'controller') {
        // Hanya aturan validasi Supplier, bukan aturan pembelian/material.
        $nameRules = "['required','string','min:3','max:255','regex:/\\A(?=(?:.*\\p{L}){3,}).+\\z/u']";
        $phoneRules = "['required','regex:/\\A[0-9]{10,15}\\z/']";
        $oldName = "'name'=>['required','string','max:255']";
        $oldPhone = "'phone'=>['required','string','max:30']";
        $updated = str_replace($oldName, "'name'=>" . $nameRules, $updated, $countName);
        $updated = str_replace($oldPhone, "'phone'=>" . $phoneRules, $updated, $countPhone);
        if (($countName !== 2 && substr_count($updated, "'name'=>" . $nameRules) !== 2)
            || ($countPhone !== 2 && substr_count($updated, "'phone'=>" . $phoneRules) !== 2)) {
            fwrite(STDERR, "GAGAL: format validasi controller berbeda dari versi yang diperiksa. Tidak ada file diubah.\n");
            exit(1);
        }
    } else {
        $nName = 0;
        $nPhone = 0;
        $updated = preg_replace_callback('/<input\b[^>]*\bname=["\'](name|phone)["\'][^>]*>/i', function ($m) use (&$nName, &$nPhone) {
            $tag = $m[0];
            $field = strtolower($m[1]);
            $attributes = $field === 'name'
                ? ['minlength' => '3', 'maxlength' => '255', 'title' => 'Nama supplier minimal 3 huruf']
                : ['type' => 'text', 'inputmode' => 'numeric', 'minlength' => '10', 'maxlength' => '15', 'pattern' => '[0-9]{10,15}', 'title' => 'Nomor telepon harus 10 sampai 15 digit angka'];
            foreach ($attributes as $key => $value) {
                $attr = ' ' . $key . '="' . htmlspecialchars($value, ENT_QUOTES) . '"';
                if (preg_match('/\s' . preg_quote($key, '/') . '\s*=\s*(["\']).*?\1/i', $tag)) {
                    $tag = preg_replace('/\s' . preg_quote($key, '/') . '\s*=\s*(["\']).*?\1/i', $attr, $tag, 1);
                } else {
                    $tag = preg_replace('/\s*\/?\>$/', $attr . '>', $tag);
                }
            }
            if ($field === 'name') { $nName++; } else { $nPhone++; }
            return $tag;
        }, $updated);
        if ($updated === null || $nName !== 1 || $nPhone !== 1) {
            fwrite(STDERR, "GAGAL: tag input pada $path berbeda. Tidak ada file diubah.\n");
            exit(1);
        }
    }
    $contents[$type] = $updated;
    $changed[$type] = $updated !== $original;
}

$backupDir = $root . '/backup_validasi_supplier_' . date('Ymd_His');
if (!mkdir($backupDir, 0755, true) && !is_dir($backupDir)) {
    fwrite(STDERR, "Gagal membuat backup $backupDir\n"); exit(1);
}
foreach ($targets as $type => $path) {
    if (!copy($path, $backupDir . '/' . basename($path))) {
        fwrite(STDERR, "Gagal backup $path; tidak ada file diubah.\n"); exit(1);
    }
}
foreach ($targets as $type => $path) {
    if ($changed[$type] && file_put_contents($path, $contents[$type]) === false) {
        fwrite(STDERR, "Gagal menyimpan $path. Backup tersedia di $backupDir\n"); exit(1);
    }
    echo ($changed[$type] ? 'DIPERBARUI: ' : 'SUDAH SESUAI: ') . $path . PHP_EOL;
}
echo "SELESAI. Backup: $backupDir\n";
echo "Validasi: Nama Supplier minimal 3 huruf (maks 255 karakter); nomor telepon angka saja 10-15 digit.\n";
