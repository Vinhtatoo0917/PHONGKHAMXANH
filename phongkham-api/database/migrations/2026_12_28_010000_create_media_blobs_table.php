<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media_blobs')) {
            Schema::create('media_blobs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('category', 64);
                $table->string('filename', 255);
                $table->string('mime_type', 100)->default('application/octet-stream');
                $table->unsignedInteger('size')->default(0);
                $table->binary('data');
                $table->timestamps();

                $table->unique(['category', 'filename'], 'uq_media_blobs_cat_file');
            });

            // Upgrade BLOB to LONGBLOB on MySQL / TiDB so PDFs & high-res scans up to 16MB fit safely
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement('ALTER TABLE media_blobs MODIFY COLUMN data LONGBLOB NOT NULL');
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media_blobs');
    }
};
