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
        if (Schema::hasTable('guidebooks')) {
            return;
        }

        Schema::create('guidebooks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255)->default('Buku Panduan Open Recruitment KMID');
            $table->string('file_path', 255);
            $table->string('file_name', 255);
            $table->string('file_size', 255)->nullable();
            $table->string('version', 255)->nullable()->default('v1.0');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guidebooks');
    }
};
