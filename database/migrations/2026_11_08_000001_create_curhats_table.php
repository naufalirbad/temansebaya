<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahkan kolom tambahan pada tabel users jika belum ada
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'prodi')) {
                    $table->string('prodi')->nullable();
                }
                if (!Schema::hasColumn('users', 'gender')) {
                    $table->string('gender')->default('Perempuan');
                }
                if (!Schema::hasColumn('users', 'energy_level')) {
                    $table->integer('energy_level')->default(0);
                }
            });
        }

        // Tabel 1: Menyimpan Sesi Curhat Mahasiswa di SQLite
        Schema::create('curhats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama_tampil');
            $table->boolean('is_anonim')->default(true);
            $table->string('kontak_notifikasi')->nullable();
            $table->string('kategori');
            $table->string('mood');
            $table->string('konselor_pilihan');
            $table->string('judul');
            $table->text('isi_curhat');
            $table->string('harapan_tanggapan');
            $table->string('status')->default('Menunggu Konselor');
            $table->text('balasan_ai_hermes')->nullable();
            $table->text('balasan_konselor')->nullable();
            $table->timestamps();
        });

        // Tabel 2: Menyimpan Pesan Diskusi / Live Chat Konseling di SQLite
        Schema::create('curhat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('curhat_id')->constrained('curhats')->cascadeOnDelete();
            $table->string('sender_role'); // 'student' atau 'counselor'
            $table->string('sender_name');
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curhat_messages');
        Schema::dropIfExists('curhats');
    }
};
