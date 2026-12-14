<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Categorie;
use App\Models\Marque;
use App\Models\CodePromo;
use App\Models\ParametreSite;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Créer les utilisateurs
        $admin = User::create([
            'nom' => 'Admin Super',
            'email' => 'admin@shoppro.com',
            'telephone' => '+33612345678',
            'mot_de_passe_hash' => Hash::make('admin123'),
            'role' => 'super_administrateur',
            'statut' => 'actif',
        ]);

        $client = User::create([
            'nom' => 'Jean Client',
            'email' => 'client@shoppro.com',
            'telephone' => '+33698765432',
            'mot_de_passe_hash' => Hash::make('client123'),
            'role' => 'client',
            'statut' => 'actif',
        ]);

        // Charger toutes les catégories et marques avant de remplir le catalogue.
        $this->call(BaseDataSeeder::class);

        $this->command->info('✅ Utilisateurs créés');

        // 2. Créer les catégories
        $categories = [
            ['nom' => 'Smartphones', 'slug' => 'smartphones'],
            ['nom' => 'Ordinateurs', 'slug' => 'ordinateurs'],
            ['nom' => 'Audio', 'slug' => 'audio'],
            ['nom' => 'Accessoires', 'slug' => 'accessoires'],
            ['nom' => 'Gaming', 'slug' => 'gaming'],
        ];

        foreach ($categories as $cat) {
            Categorie::firstOrCreate(['slug' => $cat['slug']], $cat);
        }

        $this->command->info('✅ Catégories créées');

        // 3. Créer les marques
        $marques = [
            ['nom' => 'Apple'],
            ['nom' => 'Samsung'],
            ['nom' => 'Sony'],
            ['nom' => 'Microsoft'],
            ['nom' => 'Asus'],
        ];

        foreach ($marques as $marque) {
            Marque::firstOrCreate(['nom' => $marque['nom']], $marque);
        }

        $this->command->info('✅ Marques créées');

        // Le catalogue complet est chargé par CatalogueProductsSeeder.

        // 5. Créer les codes promo
        // Ajouter 50 produits variés, chacun avec une image et un prix de 10 à 500 FC.
        $this->call(CatalogueProductsSeeder::class);

        CodePromo::create([
            'code' => 'SHOPPRO10',
            'description' => '10% de réduction',
            'type_reduction' => 'pourcentage',
            'valeur_reduction' => 10,
            'montant_minimum' => 50,
            'statut' => 'actif',
            'utilisation_max' => 100,
            'utilisation_par_user' => 1,
        ]);

        CodePromo::create([
            'code' => 'BIENVENUE10',
            'description' => '10€ de réduction',
            'type_reduction' => 'montant_fixe',
            'valeur_reduction' => 10,
            'montant_minimum' => 30,
            'statut' => 'actif',
            'utilisation_max' => 50,
            'utilisation_par_user' => 1,
        ]);

        $this->command->info('✅ Codes promo créés');

        // 6. Créer les paramètres du site
        $parametres = [
            ['cle' => 'site_nom', 'valeur' => 'ShopPro', 'type' => 'string', 'categorie' => 'general'],
            ['cle' => 'frais_livraison', 'valeur' => '9.99', 'type' => 'number', 'categorie' => 'livraison'],
            ['cle' => 'livraison_gratuite_seuil', 'valeur' => '100', 'type' => 'number', 'categorie' => 'livraison'],
        ];

        foreach ($parametres as $param) {
            ParametreSite::create($param);
        }

        $this->command->info('✅ Paramètres créés');
        $this->command->info('🎉 SEEDING TERMINÉ !');
    }
}
