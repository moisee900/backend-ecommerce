<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('images_produits') && !Schema::hasColumn('images_produits', 'chemin_fichier')) {
            Schema::table('images_produits', function (Blueprint $table) {
                $table->text('chemin_fichier')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('images_produits') && Schema::hasColumn('images_produits', 'chemin_fichier')) {
            Schema::table('images_produits', function (Blueprint $table) {
                $table->dropColumn('chemin_fichier');
            });
        }
    }
};
