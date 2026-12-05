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
        if (Schema::hasTable('prestasi_lidms')) {
            return;
        }

        Schema::create('prestasi_lidms', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->text('description');
            $table->string('medal', 50)->default('EMAS');
            $table->integer('year')->default(2024);
            $table->string('division', 150)->default('Inovasi Pembelajaran Digital');
            $table->string('team_name', 150)->nullable();
            $table->text('team_members')->nullable();
            $table->string('supervisor', 150)->nullable();
            $table->string('status', 30)->default('Dipublikasikan');
            $table->string('publication_target', 100)->default('Impact · Prestasi LIDM');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prestasi_lidms');
    }
};
