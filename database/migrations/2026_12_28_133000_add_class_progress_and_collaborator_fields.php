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
        Schema::table('users', function (Blueprint $table) {
            $table->string('kelas', 100)->nullable()->after('role');
            $table->index('kelas');
        });

        Schema::table('tugas', function (Blueprint $table) {
            $table->string('kelas', 100)->nullable()->after('dosen');
            $table->index('kelas');
        });

        Schema::table('proyek', function (Blueprint $table) {
            $table->string('kelas', 100)->nullable()->after('organisasi');
            $table->index('kelas');
        });

        Schema::table('tugas_proyek', function (Blueprint $table) {
            $table->string('status', 20)->default('belum')->after('prioritas');
            $table->unsignedTinyInteger('progres')->default(0)->after('status');
        });

        Schema::table('anggota_proyek', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('proyek_id')->constrained('users')->nullOnDelete();
            $table->unique(['proyek_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('anggota_proyek', function (Blueprint $table) {
            $table->dropUnique(['proyek_id', 'user_id']);
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('tugas_proyek', function (Blueprint $table) {
            $table->dropColumn(['status', 'progres']);
        });

        Schema::table('proyek', function (Blueprint $table) {
            $table->dropIndex(['kelas']);
            $table->dropColumn('kelas');
        });

        Schema::table('tugas', function (Blueprint $table) {
            $table->dropIndex(['kelas']);
            $table->dropColumn('kelas');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['kelas']);
            $table->dropColumn('kelas');
        });
    }
};
