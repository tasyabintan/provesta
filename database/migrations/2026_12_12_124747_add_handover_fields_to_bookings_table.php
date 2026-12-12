<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {

            // Tanggal serah terima properti kepada pembeli.
            $table->date('handover_date')
                ->nullable()
                ->after('first_due_date');

            // Nomor Berita Acara Serah Terima (BAST).
            $table->string('handover_reference', 255)
                ->nullable()
                ->after('handover_date');

            // Waktu pengakuan pendapatan diproses.
            $table->timestamp('revenue_recognized_at')
                ->nullable()
                ->after('handover_reference');

            // Accounting yang mencatat serah terima.
            $table->foreignId('handover_by')
                ->nullable()
                ->after('revenue_recognized_at')
                ->constrained('users')
                ->restrictOnDelete();

        });
    }

    public function down(): void
    {
        // Mencegah penghapusan informasi serah terima
        // apabila sudah terdapat data yang tercatat.

        $hasHandoverData = \Illuminate\Support\Facades\DB::table('bookings')
            ->where(function ($query) {
                $query->whereNotNull('handover_date')
                    ->orWhereNotNull('handover_reference')
                    ->orWhereNotNull('revenue_recognized_at')
                    ->orWhereNotNull('handover_by');
            })
            ->exists();

        if ($hasHandoverData) {
            throw new \RuntimeException(
                'Migration tidak dapat dibatalkan karena sudah terdapat data serah terima atau pengakuan pendapatan.'
            );
        }

        Schema::table('bookings', function (Blueprint $table) {

            $table->dropForeign(['handover_by']);

            $table->dropColumn([
                'handover_date',
                'handover_reference',
                'revenue_recognized_at',
                'handover_by',
            ]);

        });
    }
};