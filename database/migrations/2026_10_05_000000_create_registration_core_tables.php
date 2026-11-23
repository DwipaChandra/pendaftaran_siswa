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
        if (! Schema::hasTable('jurusan')) {
            Schema::create('jurusan', function (Blueprint $table) {
                $table->increments('id_jurusan');
                $table->string('nama_jurusan', 50);
                $table->integer('kuota');
            });
        }

        if (! Schema::hasTable('jalur_pendaftaran')) {
            Schema::create('jalur_pendaftaran', function (Blueprint $table) {
                $table->increments('id_jalur');
                $table->string('nama_jalur', 50);
            });
        }

        if (! Schema::hasTable('gelombang_pendaftaran')) {
            Schema::create('gelombang_pendaftaran', function (Blueprint $table) {
                $table->increments('id_gelombang');
                $table->string('nama_gelombang', 50);
                $table->date('tgl_buka');
                $table->date('tgl_tutup');
                $table->string('keterangan_diskon', 100)->nullable();
            });
        }

        if (! Schema::hasTable('calon_siswa')) {
            Schema::create('calon_siswa', function (Blueprint $table) {
                $table->increments('id_siswa');
                $table->unsignedInteger('id_user');
                $table->string('nama_lengkap', 100);
                $table->string('tempat_lahir', 50)->nullable();
                $table->date('tanggal_lahir')->nullable();
                $table->string('jenis_kelamin', 20)->nullable();
                $table->string('agama', 30)->nullable();
                $table->string('asal_sekolah', 100)->nullable();
                $table->text('alamat_domisili')->nullable();
                $table->string('no_whatsapp', 20)->nullable();
                $table->string('nama_bapak', 100)->nullable();
                $table->string('nama_ibu', 100)->nullable();
                $table->string('no_wa_ayah', 20)->nullable();
                $table->string('no_wa_ibu', 20)->nullable();
                $table->string('pekerjaan_bapak', 50)->nullable();
                $table->string('pekerjaan_ibu', 50)->nullable();
                $table->text('alamat_ortu')->nullable();

                $table->foreign('id_user', 'fk_calon_siswa_user')
                    ->references('id_user')
                    ->on('users')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('panitia')) {
            Schema::create('panitia', function (Blueprint $table) {
                $table->increments('id_panitia');
                $table->unsignedInteger('id_user');
                $table->string('nama_panitia', 100);
                $table->string('nip', 30)->nullable();
                $table->string('no_telepon', 20)->nullable();
                $table->string('bidang_studi', 20)->nullable();

                $table->foreign('id_user', 'fk_panitia_user')
                    ->references('id_user')
                    ->on('users')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('pendaftaran')) {
            Schema::create('pendaftaran', function (Blueprint $table) {
                $table->string('no_registrasi', 10)->primary();
                $table->unsignedInteger('id_siswa');
                $table->unsignedInteger('id_jurusan');
                $table->unsignedInteger('id_jalur');
                $table->unsignedInteger('id_gelombang');
                $table->date('tgl_daftar');
                $table->string('status_berkas', 50)->nullable();

                $table->foreign('id_siswa', 'fk_pendaftaran_siswa')
                    ->references('id_siswa')
                    ->on('calon_siswa')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreign('id_jurusan', 'fk_pendaftaran_jurusan')
                    ->references('id_jurusan')
                    ->on('jurusan')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->foreign('id_jalur', 'fk_pendaftaran_jalur')
                    ->references('id_jalur')
                    ->on('jalur_pendaftaran')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
                $table->foreign('id_gelombang', 'fk_pendaftaran_gelombang')
                    ->references('id_gelombang')
                    ->on('gelombang_pendaftaran')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasTable('verifikasi_panitia')) {
            Schema::create('verifikasi_panitia', function (Blueprint $table) {
                $table->increments('id_verifikasi');
                $table->string('no_registrasi', 10);
                $table->unsignedInteger('id_panitia');
                $table->dateTime('tgl_verifikasi');
                $table->text('catatan_verifikator')->nullable();
                $table->string('status_akhir', 50)->nullable();

                $table->foreign('no_registrasi', 'fk_verifikasi_pendaftaran')
                    ->references('no_registrasi')
                    ->on('pendaftaran')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
                $table->foreign('id_panitia', 'fk_verifikasi_panitia')
                    ->references('id_panitia')
                    ->on('panitia')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('berkas_persyaratan')) {
            Schema::create('berkas_persyaratan', function (Blueprint $table) {
                $table->increments('id_berkas');
                $table->string('no_registrasi', 10);
                $table->string('jenis_berkas', 100);
                $table->string('nama_file')->nullable();
                $table->integer('ukuran_file')->nullable();
                $table->string('path_file')->nullable();

                $table->foreign('no_registrasi', 'fk_berkas_pendaftaran')
                    ->references('no_registrasi')
                    ->on('pendaftaran')
                    ->cascadeOnUpdate()
                    ->cascadeOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('berkas_persyaratan');
        Schema::dropIfExists('verifikasi_panitia');
        Schema::dropIfExists('pendaftaran');
        Schema::dropIfExists('panitia');
        Schema::dropIfExists('calon_siswa');
        Schema::dropIfExists('gelombang_pendaftaran');
        Schema::dropIfExists('jalur_pendaftaran');
        Schema::dropIfExists('jurusan');
    }
};
