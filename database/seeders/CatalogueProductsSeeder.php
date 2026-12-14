<?php

namespace Database\Seeders;

use App\Models\Categorie;
use App\Models\ImageProduit;
use App\Models\Marque;
use App\Models\Produit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogueProductsSeeder extends Seeder
{
    /**
     * Seed a complete demo catalogue with one image for every product.
     * Prices are intentionally expressed in FC and kept between 10 and 500.
     */
    public function run(): void
    {
        $categories = Categorie::query()->pluck('id', 'slug');
        $brands = Marque::query()->pluck('id', 'nom');
        $categoryImages = [
            'smartphones' => [
                'https://images.unsplash.com/photo-1592750475338-74b7b21085ab',
                'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf',
                'https://images.unsplash.com/photo-1629494893504-d41e26a02631',
            ],
            'ordinateurs' => [
                'https://images.unsplash.com/photo-1517336714731-489689fd1ca8',
                'https://images.unsplash.com/photo-1661006670127-b560e732ce28',
            ],
            'audio' => [
                'https://images.unsplash.com/photo-1606220588913-b3aacb4d2f46',
                'https://images.unsplash.com/photo-1505740420928-5e560c06d30e',
                'https://images.unsplash.com/photo-1613629758552-443027994609',
                'https://images.unsplash.com/photo-1505751171710-1f6d0ace5a85',
                'https://images.unsplash.com/photo-1612858250434-b5358e2b3625',
                'https://images.unsplash.com/photo-1583305727488-61f82c7eae4b',
            ],
            'accessoires' => [
                'https://images.unsplash.com/photo-1629494893504-d41e26a02631',
                'https://images.unsplash.com/photo-1592750475338-74b7b21085ab',
                'https://images.unsplash.com/photo-1517336714731-489689fd1ca8',
            ],
            'gaming' => [
                'https://images.unsplash.com/photo-1602323460270-4caefc261548',
                'https://images.unsplash.com/photo-1585252149252-cf22344257f9',
                'https://images.unsplash.com/photo-1633165633439-39c2f8d02158',
            ],
            'electromenager' => [
                'https://media.power-cdn.net/images/h-870a4fee126d4f3d806ed3724c97d2f4/feelingimages/1891385/1891385_6_1200px_w_g.jpg',
                'https://img.dinos.co.jp/kp/defaultMall/images/cms/39_7930/pixta_92735525_M.jpg?Mode=cmsp1s1',
            ],
            'mode' => [
                'https://images.unsplash.com/photo-1687444334081-8ca04ed2a1a3',
                'https://images.unsplash.com/photo-1637437757614-6491c8e915b5',
            ],
            'sport' => [
                'https://images.unsplash.com/photo-1575361204480-aadea25e6e68',
                'https://images.unsplash.com/photo-1660926655155-8b1f8f9079f5',
                'https://images.unsplash.com/photo-1637437757614-6491c8e915b5',
            ],
        ];
        $imageCounters = [];

        $products = [
            // Smartphones
            ['Smartphone Nova 5G', 'smartphones', 'Samsung', 499, 'Téléphone 5G avec écran AMOLED et batterie longue durée', '1592750475338'],
            ['iPhone Compact SE', 'smartphones', 'Apple', 450, 'Smartphone compact, rapide et fiable pour le quotidien', '1610945265064'],
            ['Xperia Vision', 'smartphones', 'Sony', 399, 'Téléphone multimédia avec appareil photo haute définition', '1511707171634'],
            ['Surface Phone Go', 'smartphones', 'Microsoft', 325, 'Smartphone professionnel léger avec grande autonomie', '1523206489230'],
            ['Zenfone Essential', 'smartphones', 'Asus', 289, 'Smartphone fluide avec double caméra et charge rapide', '1541807084'],
            ['Galaxy A15', 'smartphones', 'Samsung', 199, 'Smartphone abordable avec écran lumineux', '1556656793'],
            ['iPhone Mini Reconditionné', 'smartphones', 'Apple', 275, 'Smartphone reconditionné, contrôlé et garanti', '1565846721'],

            // Ordinateurs
            ['MacBook Air 13', 'ordinateurs', 'Apple', 500, 'Ordinateur portable fin pour le travail et les études', '1496181133206'],
            ['Galaxy Book Lite', 'ordinateurs', 'Samsung', 470, 'Portable polyvalent avec écran Full HD', '1593642532744'],
            ['VAIO Creator', 'ordinateurs', 'Sony', 485, 'Ordinateur créatif pour la photo et la vidéo', '1498050108023'],
            ['Surface Laptop Go', 'ordinateurs', 'Microsoft', 430, 'Portable tactile et compact pour la mobilité', '1525547719571'],
            ['VivoBook 15', 'ordinateurs', 'Asus', 365, 'Portable bureautique avec clavier confortable', '1504707748692'],
            ['Inspiron Essential', 'ordinateurs', 'Dell', 390, 'Ordinateur familial rapide et silencieux', '1517336714731'],
            ['IdeaPad Student', 'ordinateurs', 'Lenovo', 310, 'Portable fiable pour les cours et la bureautique', '1531297484001'],

            // Audio
            ['AirPods Lite', 'audio', 'Apple', 220, 'Écouteurs sans fil compacts avec boîtier de recharge', '1606220588913'],
            ['Galaxy Buds Active', 'audio', 'Samsung', 180, 'Écouteurs Bluetooth confortables pour le sport', '1505740420928'],
            ['WH Studio Wireless', 'audio', 'Sony', 350, 'Casque audio sans fil avec réduction de bruit', '1484704849700'],
            ['Surface Headphones Go', 'audio', 'Microsoft', 290, 'Casque confortable pour les appels et la musique', '1583394838336'],
            ['ZenSound Mini', 'audio', 'Asus', 145, 'Enceinte Bluetooth portable et puissante', '1546435770'],
            ['Enceinte Party Bass', 'audio', 'HP', 260, 'Enceinte nomade avec basses renforcées', '1578319439016'],

            // Accessoires
            ['Chargeur USB-C 30W', 'accessoires', 'Apple', 35, 'Chargeur rapide universel avec port USB-C', '1523275335684'],
            ['Câble USB-C tressé', 'accessoires', 'Samsung', 10, 'Câble renforcé pour recharge et transfert de données', '1600080972464'],
            ['Coque Protective Pro', 'accessoires', 'Sony', 25, 'Coque antichoc avec finition antidérapante', '1586953208448'],
            ['Souris Bluetooth Mobile', 'accessoires', 'Microsoft', 45, 'Souris silencieuse pour ordinateur portable', '1625842268584'],
            ['Clavier Compact Sans Fil', 'accessoires', 'Asus', 70, 'Clavier compact avec connexion Bluetooth', '1612815154858'],
            ['Sacoche Laptop 15', 'accessoires', 'Dell', 85, 'Sacoche rembourrée pour ordinateur 15 pouces', '1585386959984'],
            ['Hub USB Multiports', 'accessoires', 'Lenovo', 95, 'Hub USB avec HDMI et lecteur de cartes', '1593642532976'],

            // Gaming
            ['Xbox Wireless Controller', 'gaming', 'Microsoft', 210, 'Manette sans fil ergonomique pour console et PC', '1593305841991'],
            ['ROG Gaming Mouse', 'gaming', 'Asus', 125, 'Souris gaming précise avec éclairage RGB', '1542751371'],
            ['PlayStation Headset', 'gaming', 'Sony', 240, 'Casque gaming avec microphone intégré', '1603481546238'],
            ['Clavier Gaming TKL', 'gaming', 'Lenovo', 160, 'Clavier mécanique compact pour joueurs', '1560419015'],
            ['Tapis de Souris XL', 'gaming', 'Dell', 55, 'Grand tapis de souris avec surface de précision', '1547394765'],
            ['Webcam Stream HD', 'gaming', 'HP', 190, 'Webcam HD pour streaming et visioconférence', '1598550476434'],

            // Électroménager
            ['Bouilloire Express', 'electromenager', 'Samsung', 75, 'Bouilloire électrique avec arrêt automatique', '1583845112203'],
            ['Mixeur Compact', 'electromenager', 'Asus', 110, 'Mixeur compact pour smoothies et préparations', '1556911220'],
            ['Cafetière Filter Pro', 'electromenager', 'Lenovo', 165, 'Cafetière familiale avec maintien au chaud', '1571175443880'],
            ['Fer à Repasser Vapeur', 'electromenager', 'Sony', 90, 'Fer vapeur léger avec semelle antiadhésive', '1585517762066'],
            ['Aspirateur Balai Mini', 'electromenager', 'Dell', 280, 'Aspirateur sans fil pour nettoyage rapide', '1558317374'],
            ['Ventilateur Silencieux', 'electromenager', 'HP', 130, 'Ventilateur compact à trois vitesses', '1618940153855'],

            // Mode
            ['Veste Urban Classic', 'mode', 'Nike', 240, 'Veste légère au style urbain et intemporel', '1529139574466'],
            ['Sneakers Everyday', 'mode', 'Adidas', 280, 'Baskets confortables pour tous les jours', '1551488833'],
            ['T-shirt Essential', 'mode', 'Nike', 65, 'T-shirt en coton doux coupe moderne', '1558618666'],
            ['Sac à Dos City', 'mode', 'Adidas', 150, 'Sac à dos pratique pour la ville et les études', '1515886657613'],
            ['Casquette Street', 'mode', 'Nike', 45, 'Casquette ajustable avec visière classique', '1539109136881'],
            ['Pantalon Jogger Confort', 'mode', 'Adidas', 125, 'Jogger souple pour une tenue décontractée', '1490481651871'],

            // Sport
            ['Chaussures Running Flex', 'sport', 'Nike', 320, 'Chaussures de course légères avec amorti dynamique', '1517836357463'],
            ['Maillot Training Pro', 'sport', 'Adidas', 95, 'Maillot respirant pour entraînement intensif', '1538805060514'],
            ['Ballon Football Match', 'sport', 'Nike', 80, 'Ballon cousu main pour entraînement et match', '1546483875'],
            ['Gourde Sport Inox', 'sport', 'Adidas', 60, 'Gourde isotherme en acier inoxydable', '1599058917212'],
            ['Sac de Sport Performance', 'sport', 'Nike', 185, 'Sac spacieux avec compartiment chaussures', '1571019613454'],
        ];

        foreach ($products as [$name, $categorySlug, $brandName, $price, $description, $_imageId]) {
            $categoryId = $categories[$categorySlug] ?? null;
            $brandId = $brands[$brandName] ?? null;

            if (!$categoryId || !$brandId) {
                continue;
            }

            $images = $categoryImages[$categorySlug] ?? [];
            if ($images === []) {
                continue;
            }

            $imageIndex = $imageCounters[$categorySlug] ?? 0;
            $imageUrl = $images[$imageIndex % count($images)];
            $imageCounters[$categorySlug] = $imageIndex + 1;

            if (str_starts_with($imageUrl, 'https://images.unsplash.com/')) {
                $imageUrl .= '?auto=format&fit=crop&w=900&q=85';
            }

            $product = Produit::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'nom' => $name,
                    'description' => $description,
                    'prix' => $price,
                    'prix_remise' => null,
                    'quantite_stock' => 25,
                    'categorie_id' => $categoryId,
                    'marque_id' => $brandId,
                    'statut' => 'actif',
                ]
            );

            ImageProduit::updateOrCreate(
                ['produit_id' => $product->id, 'ordre' => 0],
                [
                    'url_image' => $imageUrl,
                    'est_principale' => true,
                ]
            );
        }

        $this->command?->info('✅ 50 produits du catalogue créés ou mis à jour avec leurs images.');
    }
}
