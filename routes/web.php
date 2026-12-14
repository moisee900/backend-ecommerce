<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Secours pour les hébergements qui ne permettent pas de créer le lien public storage.
Route::get('/storage/{path}', function (string $path) {
    $path = ltrim(str_replace('..', '', $path), '/');
    $disk = Storage::disk('public');
    abort_unless($disk->exists($path), 404);
    return response()->file($disk->path($path));
})->where('path', '.*');

// Route principale - Redirection vers le frontend
Route::get('/', function () {
    $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

    if ($frontendUrl !== '') {
        return redirect($frontendUrl);
    }
    
    // Sinon, afficher une page d'accueil personnalisée
    return view('welcome-custom');
});

// Health check pour Render
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'service' => 'ShopPro Backend API',
        'timestamp' => now(),
        'php_version' => PHP_VERSION,
        'laravel_version' => app()->version(),
        'database' => (function() {
            try {
                DB::connection()->getPdo();
                return 'connected';
            } catch (\Exception $e) {
                return 'disconnected: ' . $e->getMessage();
            }
        })(),
    ]);
});

// Route API info
Route::get('/api', function () {
    return response()->json([
        'name' => 'ShopPro API',
        'version' => '1.0.0',
        'endpoints' => [
            'products' => '/api/products',
            'categories' => '/api/categories',
            'brands' => '/api/brands',
            'auth' => '/api/login, /api/register',
        ],
    ]);
});
Route::get('/clear-cache', function() {
    Artisan::call('optimize:clear');
    Artisan::call('config:clear');
    Artisan::call('cache:clear');
    Artisan::call('view:clear');
    Artisan::call('route:clear');
    return response()->json([
        'success' => true,
        'message' => 'Le cache de Laravel a été vidé avec succès !',
    ]);
});
