<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel users dari create_kmid_schema belum punya kolom standar Laravel
 * (name, password, remember_token, updated_at), padahal model User, seeder,
 * login, dan register memakainya. Migration ini melengkapinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'name')) {
                $table->string('name', 150)->nullable()->after('id');
            }
            if (! Schema::hasColumn('users', 'password')) {
                $table->string('password', 255)->nullable()->after('email');
            }
            if (! Schema::hasColumn('users', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'remember_token')) {
                $table->rememberToken();
            }
            if (! Schema::hasColumn('users', 'updated_at')) {
                $table->timestamp('updated_at')->nullable();
            }
        });

        // roles_id wajib diisi di skema lama, tapi kode sekarang memakai kolom `role`.
        if (Schema::hasColumn('users', 'roles_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('roles_id')->nullable()->change();
            });
        }

        if (Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->change();
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['name', 'password', 'email_verified_at', 'remember_token', 'updated_at'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
