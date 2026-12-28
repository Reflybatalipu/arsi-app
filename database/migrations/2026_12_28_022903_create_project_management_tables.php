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
        Schema::create('proyek', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nama');
            $table->string('organisasi')->nullable();
            $table->text('deskripsi')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->json('hari_kerja')->nullable();
            $table->timestamps();

            $table->index(['user_id']);
        });

        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyek')->cascadeOnDelete();
            $table->string('nama');
            $table->date('tanggal');
            $table->boolean('berulang')->default(false);
            $table->timestamps();

            $table->index(['proyek_id', 'tanggal']);
        });

        Schema::create('anggota_proyek', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyek')->cascadeOnDelete();
            $table->string('nama');
            $table->string('peran')->nullable();
            $table->string('email')->nullable();
            $table->string('telepon', 50)->nullable();
            $table->decimal('biaya_harian', 12, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('cuti_anggota', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_proyek_id')->constrained('anggota_proyek')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('tugas_proyek', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyek')->cascadeOnDelete();
            $table->foreignId('induk_id')->nullable()->constrained('tugas_proyek')->cascadeOnDelete();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->date('mulai')->nullable();
            $table->unsignedInteger('durasi')->default(1);
            $table->string('prioritas')->default('sedang');
            $table->string('warna', 20)->default('#0067c0');
            $table->timestamps();

            $table->index(['proyek_id', 'induk_id']);
        });

        Schema::create('ketergantungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proyek_id')->constrained('proyek')->cascadeOnDelete();
            $table->foreignId('pendahulu_id')->constrained('tugas_proyek')->cascadeOnDelete();
            $table->foreignId('penerus_id')->constrained('tugas_proyek')->cascadeOnDelete();
            $table->string('tipe', 2)->default('FS');
            $table->integer('jeda')->default(0);
            $table->timestamps();

            $table->unique(['pendahulu_id', 'penerus_id']);
        });

        Schema::create('penugasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tugas_proyek_id')->constrained('tugas_proyek')->cascadeOnDelete();
            $table->foreignId('anggota_proyek_id')->constrained('anggota_proyek')->cascadeOnDelete();
            $table->string('peran')->nullable();
            $table->timestamps();

            $table->unique(['tugas_proyek_id', 'anggota_proyek_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penugasan');
        Schema::dropIfExists('ketergantungan');
        Schema::dropIfExists('tugas_proyek');
        Schema::dropIfExists('cuti_anggota');
        Schema::dropIfExists('anggota_proyek');
        Schema::dropIfExists('hari_libur');
        Schema::dropIfExists('proyek');
    }
};
