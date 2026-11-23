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
        if (Schema::hasTable('pendaftaran')) {
            Schema::table('pendaftaran', function (Blueprint $table): void {
                if (! Schema::hasColumn('pendaftaran', 'sub_jalur')) {
                    $table->string('sub_jalur', 100)->nullable()->after('id_jalur');
                }

                if (! Schema::hasColumn('pendaftaran', 'nama_sub_jalur')) {
                    $table->string('nama_sub_jalur', 255)->nullable()->after('sub_jalur');
                }

                if (! Schema::hasColumn('pendaftaran', 'voucher_jenis')) {
                    $table->string('voucher_jenis', 50)->nullable()->after('nama_sub_jalur');
                }

                if (! Schema::hasColumn('pendaftaran', 'voucher_kode')) {
                    $table->string('voucher_kode', 100)->nullable()->after('voucher_jenis');
                }

                if (! Schema::hasColumn('pendaftaran', 'mou_tepat_waktu')) {
                    $table->boolean('mou_tepat_waktu')->default(true)->after('voucher_kode');
                }
            });
        }

        if (Schema::hasTable('keuangan_siswa')) {
            Schema::table('keuangan_siswa', function (Blueprint $table): void {
                if (! Schema::hasColumn('keuangan_siswa', 'durasi_spp')) {
                    $table->string('durasi_spp', 50)->nullable()->after('diskon_spp_custom');
                }

                if (! Schema::hasColumn('keuangan_siswa', 'durasi_dpp')) {
                    $table->string('durasi_dpp', 50)->nullable()->after('diskon_dpp_custom');
                }

                if (! Schema::hasColumn('keuangan_siswa', 'diskon_jalur_persen')) {
                    $table->decimal('diskon_jalur_persen', 5, 2)->nullable()->after('durasi_dpp');
                }

                if (! Schema::hasColumn('keuangan_siswa', 'diskon_jurusan_persen')) {
                    $table->decimal('diskon_jurusan_persen', 5, 2)->nullable()->after('diskon_jalur_persen');
                }

                if (! Schema::hasColumn('keuangan_siswa', 'diskon_pendaftaran_persen')) {
                    $table->decimal('diskon_pendaftaran_persen', 5, 2)->nullable()->after('diskon_jurusan_persen');
                }

                if (! Schema::hasColumn('keuangan_siswa', 'minimal_daftar_ulang')) {
                    $table->decimal('minimal_daftar_ulang', 12, 2)->nullable()->after('diskon_pendaftaran_persen');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('keuangan_siswa')) {
            $columns = [
                'durasi_spp',
                'durasi_dpp',
                'diskon_jalur_persen',
                'diskon_jurusan_persen',
                'diskon_pendaftaran_persen',
                'minimal_daftar_ulang',
            ];
            $existingColumns = array_filter($columns, fn (string $column): bool => Schema::hasColumn('keuangan_siswa', $column));

            if ($existingColumns !== []) {
                Schema::table('keuangan_siswa', function (Blueprint $table) use ($existingColumns): void {
                    $table->dropColumn($existingColumns);
                });
            }
        }

        if (Schema::hasTable('pendaftaran')) {
            $columns = [
                'sub_jalur',
                'nama_sub_jalur',
                'voucher_jenis',
                'voucher_kode',
                'mou_tepat_waktu',
            ];
            $existingColumns = array_filter($columns, fn (string $column): bool => Schema::hasColumn('pendaftaran', $column));

            if ($existingColumns !== []) {
                Schema::table('pendaftaran', function (Blueprint $table) use ($existingColumns): void {
                    $table->dropColumn($existingColumns);
                });
            }
        }
    }
};
