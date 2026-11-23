<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pendaftaran') || ! Schema::hasColumn('pendaftaran', 'no_registrasi')) {
            return;
        }

        Schema::disableForeignKeyConstraints();

        try {
            $pendaftarans = DB::table('pendaftaran')->get(['no_registrasi']);
            $relatedTables = [
                'berkas_persyaratan',
                'verifikasi_panitia',
                'keuangan_siswa',
                'pembayaran_siswa',
                'admin_activity_logs',
            ];

            foreach ($pendaftarans as $p) {
                $oldReg = (string) $p->no_registrasi;
                if (ctype_digit($oldReg) && strlen($oldReg) < 3) {
                    $newReg = str_pad($oldReg, 3, '0', STR_PAD_LEFT);

                    DB::table('pendaftaran')->where('no_registrasi', $oldReg)->update(['no_registrasi' => $newReg]);
                    foreach ($relatedTables as $relatedTable) {
                        if (Schema::hasTable($relatedTable) && Schema::hasColumn($relatedTable, 'no_registrasi')) {
                            DB::table($relatedTable)->where('no_registrasi', $oldReg)->update(['no_registrasi' => $newReg]);
                        }
                    }
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Non-destructive reverse
    }
};
