<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            if (!Schema::hasColumn('users', 'telephone')) {
                $table->string('telephone', 30)->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'role')) {
                $table->string('role', 40)->default('client')->after('telephone');
            }
            if (!Schema::hasColumn('users', 'statut')) {
                $table->string('statut', 30)->default('actif')->after('role');
            }
        });

        DB::statement(
            "INSERT INTO users (name, email, telephone, role, statut, email_verified_at, password, created_at, updated_at)
             SELECT nom, email, telephone, role, statut, email_verified_at, mot_de_passe_hash, created_at, updated_at
             FROM utilisateurs u
             ON DUPLICATE KEY UPDATE name = VALUES(name), telephone = VALUES(telephone), role = VALUES(role), statut = VALUES(statut), password = VALUES(password), updated_at = VALUES(updated_at)"
        );
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                foreach (['telephone', 'role', 'statut'] as $column) {
                    if (Schema::hasColumn('users', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
