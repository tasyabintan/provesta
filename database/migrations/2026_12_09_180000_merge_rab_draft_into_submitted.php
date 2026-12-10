<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Tidak menghapus RAB, rincian, atau jurnal. Hanya menyatukan status lama.
        DB::table('budgets')->where('status', 'draft')->update(['status' => 'submitted']);

        // MySQL: RAB yang dibuat langsung via SQL juga memakai status Submitted.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE budgets ALTER COLUMN status SET DEFAULT 'submitted'");
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan Submitted menjadi Draft secara otomatis karena
        // sesudah migrasi keduanya tidak dapat dibedakan. Data sengaja dijaga.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE budgets ALTER COLUMN status SET DEFAULT 'draft'");
        }
    }
};
