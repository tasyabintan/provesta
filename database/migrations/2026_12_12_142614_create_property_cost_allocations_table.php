<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_cost_allocations', function (Blueprint $table) {

            $table->id();

            $table->foreignId('project_id')
                ->constrained('construction_projects')
                ->restrictOnDelete();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            // Proporsi alokasi dalam basis points.
            // 10000 = 100%
            // 4000  = 40%
            $table->unsignedSmallInteger('allocation_basis_points');

            // Dasar pembagian biaya.
            $table->string('allocation_basis', 255);

            // Nilai biaya bersama saat difinalisasi.
            $table->decimal('allocated_amount', 18, 2)
                ->nullable();

            // Total biaya bersama proyek saat finalisasi.
            $table->decimal('shared_cost_snapshot', 18, 2)
                ->nullable();

            // Bukti atau referensi dasar pembagian biaya.
            $table->string('reference_number', 255);

            $table->text('notes')->nullable();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->timestamp('approved_at')->nullable();

            $table->timestamp('finalized_at')->nullable();

            $table->timestamps();

            // Satu unit hanya memiliki satu alokasi
            // dalam proyek pembangunan yang sama.
            $table->unique(
                ['project_id', 'unit_id'],
                'property_cost_allocations_project_unit_unique'
            );
        });
    }

    public function down(): void
    {
        if (
            Schema::hasTable('property_cost_allocations')
            && DB::table('property_cost_allocations')->exists()
        ) {
            throw new \RuntimeException(
                'Migration tidak dapat dibatalkan karena sudah terdapat data alokasi biaya properti.'
            );
        }

        Schema::dropIfExists('property_cost_allocations');
    }
};