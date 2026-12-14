<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ImageProduit extends Model
{
    use HasFactory;

    protected $table = 'images_produits';

    protected $fillable = ['produit_id', 'url_image', 'chemin_fichier', 'est_principale', 'ordre'];

    protected $casts = [
        'est_principale' => 'boolean',
    ];

    public function getUrlImageAttribute(?string $value): ?string
    {
        if (!empty($this->attributes['chemin_fichier'])) {
            return self::publicUrl((string) $this->attributes['chemin_fichier']);
        }

        if (!$value) {
            return null;
        }

        $storagePrefix = rtrim((string) config('app.url'), '/') . '/storage/';
        $storagePosition = strpos($value, '/storage/');

        if ($storagePosition !== false) {
            return self::publicUrl(substr($value, $storagePosition + strlen('/storage/')));
        }

        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            $legacyPath = preg_replace('~^(?:products/|product-images/)~', 'produits/', $value);
            $url = self::publicUrl($legacyPath);

            return str_ends_with($url, '/images/product-placeholder.svg') ? $value : $url;
        }

        return $value;
    }

    private static function publicUrl(string $path): string
    {
        $normalizedPath = ltrim((string) preg_replace('~^(?:(?:/?storage/)+|/?public/)~', '', $path), '/');
        $disk = Storage::disk('public');
        $legacyDisk = Storage::disk('local');

        if (!$disk->exists($normalizedPath) && $legacyDisk->exists('public/' . $normalizedPath)) {
            $disk->put($normalizedPath, $legacyDisk->get('public/' . $normalizedPath));
        }

        if (!$disk->exists($normalizedPath)) {
            return asset('images/product-placeholder.svg');
        }

        $publicBaseUrl = config('filesystems.disks.public.url');

        return rtrim((string) $publicBaseUrl, '/') . '/' . $normalizedPath;
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class, 'produit_id');
    }
}