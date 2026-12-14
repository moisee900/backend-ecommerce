<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('commandes', 'paiement_fractionne')) {
            Schema::table('commandes', function (Blueprint $table): void {
                $table->boolean('paiement_fractionne')->default(true)->after('statut_paiement');
                $table->decimal('montant_paye', 10, 2)->default(0)->after('paiement_fractionne');
                $table->decimal('montant_restant', 10, 2)->default(0)->after('montant_paye');
                $table->timestamp('solde_paye_le')->nullable()->after('montant_restant');
                $table->string('mode_paiement_solde', 50)->nullable()->after('solde_paye_le');
            });
        }

        if (!Schema::hasColumn('paiements', 'tranche')) {
            Schema::table('paiements', function (Blueprint $table): void {
                $table->string('tranche', 20)->default('acompte')->after('montant');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('paiements', 'tranche')) {
            Schema::table('paiements', fn (Blueprint $table) => $table->dropColumn('tranche'));
        }

        if (Schema::hasColumn('commandes', 'paiement_fractionne')) {
            Schema::table('commandes', function (Blueprint $table): void {
                $table->dropColumn([
                    'paiement_fractionne',
                    'montant_paye',
                    'montant_restant',
                    'solde_paye_le',
                    'mode_paiement_solde',
                ]);
            });
        }
    }
};
