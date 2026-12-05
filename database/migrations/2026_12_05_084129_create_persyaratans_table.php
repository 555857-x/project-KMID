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
        if (Schema::hasTable('persyaratans')) {
            return;
        }

        Schema::create('persyaratans', function (Blueprint $table) {
            $table->id();
            $table->string('division', 100);
            $table->text('summary');
            $table->text('details')->nullable();
            $table->string('status', 30)->default('Dipublikasikan');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('persyaratans');
    }
};
