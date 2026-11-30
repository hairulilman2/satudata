<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data warehouse Satu Data Sulteng (star schema), prefix dw_.
 *
 * Dimensi : wilayah, OPD, kategori, indikator, waktu.
 * Fakta   : nilai indikator (satu baris per submission x wilayah x periode)
 *           dan pengumpulan data (satu baris per tugas pengumpulan).
 * Kendali : dw_etl_runs (riwayat proses) dan dw_rejected_rows (baris ditolak).
 *
 * Kolom bendera (diserahkan, tepat_waktu, dst.) memakai tinyint 0/1 agar SUM()
 * berjalan sama di SQLite, MySQL, dan PostgreSQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dw_dim_wilayah', function (Blueprint $table): void {
            $table->id();
            $table->string('kode', 16)->unique();
            $table->string('nama')->unique();
            $table->string('tingkat', 16); // provinsi | kabupaten | kota
        });

        Schema::create('dw_dim_opd', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('opd_id')->unique(); // organizations.id
            $table->string('kode')->nullable();
            $table->string('nama');
        });

        Schema::create('dw_dim_kategori', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('kategori_id')->unique(); // categories.id
            $table->string('nama');
        });

        Schema::create('dw_dim_indikator', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('data_master_id')->unique(); // data_masters.id
            $table->string('kode')->nullable();
            $table->string('nama');
            $table->string('akses', 32);
            $table->foreignId('kategori_key')->nullable()->constrained('dw_dim_kategori')->nullOnDelete();
            $table->foreignId('opd_key')->nullable()->constrained('dw_dim_opd')->nullOnDelete();
        });

        Schema::create('dw_dim_waktu', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
        });

        Schema::create('dw_fact_nilai_indikator', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('submission_id')->index();
            $table->foreignId('indikator_key')->constrained('dw_dim_indikator')->cascadeOnDelete();
            $table->foreignId('wilayah_key')->constrained('dw_dim_wilayah')->cascadeOnDelete();
            $table->foreignId('opd_key')->nullable()->constrained('dw_dim_opd')->nullOnDelete();
            $table->foreignId('kategori_key')->nullable()->constrained('dw_dim_kategori')->nullOnDelete();
            $table->foreignId('waktu_key')->constrained('dw_dim_waktu')->cascadeOnDelete();
            $table->string('periode', 120);
            $table->decimal('nilai', 20, 4);
            $table->string('akses', 32);
            // Jejak integritas: cocokkan dengan blockchain_anchors / explorer.
            $table->char('data_hash', 64)->nullable();
            $table->string('tx_hash', 80)->nullable();
            $table->unsignedBigInteger('block_number')->nullable();
            $table->timestamp('loaded_at')->nullable();

            $table->unique(['submission_id', 'wilayah_key', 'periode'], 'dw_fact_nilai_unique');
            $table->index(['waktu_key', 'wilayah_key']);
            $table->index(['indikator_key', 'waktu_key']);
        });

        Schema::create('dw_fact_pengumpulan', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('task_id')->unique(); // collection_tasks.id
            $table->foreignId('opd_key')->constrained('dw_dim_opd')->cascadeOnDelete();
            $table->foreignId('indikator_key')->constrained('dw_dim_indikator')->cascadeOnDelete();
            $table->foreignId('kategori_key')->nullable()->constrained('dw_dim_kategori')->nullOnDelete();
            $table->foreignId('waktu_key')->constrained('dw_dim_waktu')->cascadeOnDelete(); // tahun batas waktu
            $table->string('status', 24);
            $table->unsignedTinyInteger('diserahkan')->default(0);
            $table->unsignedTinyInteger('tepat_waktu')->default(0);
            $table->unsignedTinyInteger('terlambat')->default(0);
            $table->unsignedInteger('jumlah_revisi')->default(0);
            $table->decimal('lama_review_hari', 8, 2)->nullable();
            $table->unsignedTinyInteger('dipublikasikan')->default(0);
            $table->unsignedTinyInteger('tercatat_blockchain')->default(0);
            $table->timestamp('loaded_at')->nullable();

            $table->index(['waktu_key', 'opd_key']);
        });

        Schema::create('dw_etl_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('pemicu', 24); // manual | jadwal | persetujuan
            $table->string('status', 16); // running | success | failed
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('diekstrak')->default(0);
            $table->unsignedInteger('dimuat')->default(0);
            $table->unsignedInteger('ditolak')->default(0);
            $table->text('pesan_error')->nullable();
        });

        Schema::create('dw_rejected_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('etl_run_id')->constrained('dw_etl_runs')->cascadeOnDelete();
            $table->unsignedBigInteger('submission_id')->nullable()->index();
            $table->string('alasan');
            $table->json('data')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dw_rejected_rows');
        Schema::dropIfExists('dw_etl_runs');
        Schema::dropIfExists('dw_fact_pengumpulan');
        Schema::dropIfExists('dw_fact_nilai_indikator');
        Schema::dropIfExists('dw_dim_waktu');
        Schema::dropIfExists('dw_dim_indikator');
        Schema::dropIfExists('dw_dim_kategori');
        Schema::dropIfExists('dw_dim_opd');
        Schema::dropIfExists('dw_dim_wilayah');
    }
};
