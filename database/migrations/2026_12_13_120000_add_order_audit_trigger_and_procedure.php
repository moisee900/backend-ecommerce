<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('commandes') || !Schema::hasTable('historique_statuts_commandes')) {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS trg_commandes_statut_historique');
        DB::unprepared(<<<'SQL'
            CREATE TRIGGER trg_commandes_statut_historique
            AFTER UPDATE ON commandes
            FOR EACH ROW
            BEGIN
                IF NOT (OLD.statut <=> NEW.statut) THEN
                    INSERT INTO historique_statuts_commandes
                        (commande_id, ancien_statut, nouveau_statut, modifie_par, commentaire, cree_le)
                    VALUES
                        (NEW.id, OLD.statut, NEW.statut, NULL, 'Historique automatique par la base', CURRENT_TIMESTAMP);
                END IF;
            END
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_recalculer_solde_commande');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_recalculer_solde_commande(IN p_commande_id BIGINT)
            BEGIN
                UPDATE commandes
                SET
                    montant_restant = GREATEST(
                        0,
                        ROUND(montant_total + frais_livraison - reduction - montant_paye, 2)
                    ),
                    statut_paiement = CASE
                        WHEN montant_paye <= 0 THEN 'non_paye'
                        WHEN montant_paye < (montant_total + frais_livraison - reduction) THEN 'partiel'
                        ELSE 'paye'
                    END,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = p_commande_id;

                SELECT id, numero_commande, montant_paye, montant_restant, statut_paiement
                FROM commandes
                WHERE id = p_commande_id;
            END
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_commandes_statut_historique');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_recalculer_solde_commande');
    }
};
