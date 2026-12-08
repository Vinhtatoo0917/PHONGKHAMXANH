<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ai_chat_messages')) {
            Schema::create('ai_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('MaTaiKhoan')->index();
                $table->string('session_id', 64)->index();
                $table->string('session_title', 150)->nullable();
                $table->string('role', 16); // 'user' | 'model'
                $table->text('content');
                $table->string('recommended_khoa', 120)->nullable();
                $table->json('recommended_services')->nullable();
                $table->boolean('is_emergency')->default(false);
                $table->string('source', 32)->nullable();
                $table->timestamps();

                $table->index(['MaTaiKhoan', 'session_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_chat_messages');
    }
};
