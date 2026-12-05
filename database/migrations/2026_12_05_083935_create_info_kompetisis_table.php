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
        if (Schema::hasTable('info_kompetisis')) {
            return;
        }

        Schema::create('info_kompetisis', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->text('description');
            $table->string('organizer', 150);
            $table->integer('year')->default(2025);
            $table->string('deadline', 100);
            $table->string('notes', 150)->nullable();
            $table->string('link', 255)->nullable();
            $table->string('link_label', 150)->nullable();
            $table->string('status', 30)->default('Dipublikasikan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('info_kompetisis');
    }
};
