<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beritas', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('slug', 220)->unique();
            $table->string('kategori', 20)->index();
            $table->string('label', 60)->nullable();
            $table->string('lokasi', 120)->nullable();
            $table->string('ringkasan', 300);
            $table->longText('isi');
            $table->string('cover')->nullable();
            $table->json('tags')->nullable();
            // Slug tag dalam satu teks (",lidm-2024,emas,") supaya filter keyword cukup pakai LIKE.
            $table->string('tag_index', 500)->nullable();
            $table->boolean('is_featured')->default(false);
            $table->string('status', 20)->default('Draf');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beritas');
    }
};
