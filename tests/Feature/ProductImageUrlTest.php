<?php

namespace Tests\Feature;

use App\Models\ImageProduit;
use App\Models\Produit;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageUrlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'https://api.shop.example',
            'filesystems.disks.public.url' => 'https://cdn.shop.example/storage',
        ]);
        Storage::fake('public');
    }

    public function test_localhost_storage_url_is_rewritten_to_public_storage_url(): void
    {
        Storage::disk('public')->put('produits/iphone.jpg', 'image-bytes');
        $image = new ImageProduit();
        $image->setRawAttributes([
            'url_image' => 'https://localhost:8000/storage/produits/iphone.jpg',
        ]);

        $this->assertSame('https://cdn.shop.example/storage/produits/iphone.jpg', $image->url_image);
    }

    public function test_missing_product_image_uses_public_placeholder(): void
    {
        $image = new ImageProduit();
        $image->setRawAttributes([
            'url_image' => 'https://localhost:8000/storage/produits/missing.jpg',
        ]);

        $this->assertSame('https://api.shop.example/images/product-placeholder.svg', $image->url_image);
    }

    public function test_product_prefers_an_available_primary_image_and_falls_back_to_public_placeholder(): void
    {
        Storage::disk('public')->put('produits/primary.jpg', 'image-bytes');
        $mainImage = new ImageProduit();
        $mainImage->setRawAttributes([
            'url_image' => 'produits/primary.jpg',
            'est_principale' => true,
            'ordre' => 0,
        ]);
        $product = new Produit();
        $product->setRelation('images', collect([$mainImage]));

        $this->assertSame('https://cdn.shop.example/storage/produits/primary.jpg', $product->image_display_url);

        Storage::fake('public');
        $missingProduct = new Produit();
        $missingImage = new ImageProduit();
        $missingImage->setRawAttributes([
            'url_image' => 'https://localhost:8000/storage/produits/missing.jpg',
            'est_principale' => true,
            'ordre' => 0,
        ]);
        $missingProduct->setRelation('images', collect([$missingImage]));

        $this->assertSame('https://api.shop.example/images/product-placeholder.svg', $missingProduct->image_display_url);
    }
}
