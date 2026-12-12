<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master proyek pembangunan
        Schema::create('construction_projects', function (Blueprint $table) {
            $table->id();
            $table->string('project_name', 255);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->foreignId('created_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 2. Relasi proyek dengan banyak unit
        Schema::create('construction_project_units', function (Blueprint $table) {
            $table->id();

            $table->foreignId('project_id')
                ->constrained('construction_projects')
                ->restrictOnDelete();

            $table->foreignId('unit_id')
                ->constrained('units')
                ->restrictOnDelete();

            // Satu unit hanya boleh terikat pada satu proyek.
            $table->unique('unit_id');

            $table->timestamps();
        });

        // 3. Tambahkan relasi proyek pada RAB
        Schema::table('budgets', function (Blueprint $table) {
            $table->foreignId('project_id')
                ->nullable()
                ->after('id')
                ->constrained('construction_projects')
                ->restrictOnDelete();

            $table->unique(
                ['project_id', 'revision_number'],
                'budgets_project_revision_unique'
            );
        });

        // 4. Migrasikan data RAB lama tanpa menghapus riwayat.
        DB::transaction(function () {
            $unitIds = DB::table('budgets')
                ->distinct()
                ->pluck('unit_id');

            foreach ($unitIds as $unitId) {
                $oldBudgets = DB::table('budgets')
                    ->where('unit_id', $unitId)
                    ->orderBy('revision_number')
                    ->orderBy('id')
                    ->get();

                $firstBudget = $oldBudgets->first();

                if (!$firstBudget) {
                    continue;
                }

                $unit = DB::table('units')
                    ->where('id', $unitId)
                    ->first();

                $unitCode = $unit?->code ?? ('UNIT-' . $unitId);

                $projectId = DB::table('construction_projects')
                    ->insertGetId([
                        'project_name' => 'Pembangunan ' . $unitCode,
                        'start_date' => null,
                        'end_date' => null,
                        'created_by' => $firstBudget->created_by,
                        'notes' => 'Migrasi dari RAB unit sebelumnya.',
                        'created_at' => $firstBudget->created_at ?? now(),
                        'updated_at' => now(),
                    ]);

                DB::table('construction_project_units')->insert([
                    'project_id' => $projectId,
                    'unit_id' => $unitId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('budgets')
                    ->where('unit_id', $unitId)
                    ->update([
                        'project_id' => $projectId,
                    ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('budgets', function (Blueprint $table) {
            $table->dropUnique('budgets_project_revision_unique');
            $table->dropForeign(['project_id']);
            $table->dropColumn('project_id');
        });

        Schema::dropIfExists('construction_project_units');
        Schema::dropIfExists('construction_projects');
    }
};