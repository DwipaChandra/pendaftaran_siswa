<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('calon_siswa') && ! Schema::hasColumn('calon_siswa', 'nisn')) {
            Schema::table('calon_siswa', function (Blueprint $table): void {
                $table->string('nisn', 10)->nullable()->unique()->after('nama_lengkap');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('calon_siswa') && Schema::hasColumn('calon_siswa', 'nisn')) {
            Schema::table('calon_siswa', function (Blueprint $table): void {
                if (Schema::hasIndex('calon_siswa', 'calon_siswa_nisn_unique')) {
                    $table->dropUnique('calon_siswa_nisn_unique');
                }

                $table->dropColumn('nisn');
            });
        }
    }
};
