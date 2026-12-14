<?php

namespace App\Services;

use App\Models\Commande;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class MaishaPayService
{
    public function initierMobileMoney(
        Commande $commande,
        string $transactionRef,
        float $montant,
        int $gatewayMode,
        string $publicKey,
        string $secretKey,
        string $provider,
        string $walletID
    ): Response {
        // Utilise l’URL publique configurée, avec une valeur locale pour les tests.
        $callbackUrl = rtrim((string) (config('services.maishapay.callback_url') ?: config('app.url')), '/') . '/api/payment/maishapay/callback';
        $payload = [
            'transactionReference' => $transactionRef,
            'gatewayMode' => $gatewayMode,
            'publicApiKey' => $publicKey,
            'secretApiKey' => $secretKey,
            'order' => [
                'amount' => number_format($montant, 2, '.', ''),
                'currency' => 'USD',
                'customerFullName' => $commande->utilisateur?->nom ?? 'Client ShopPro',
                'customerEmailAdress' => $commande->utilisateur?->email,
            ],
            'paymentChannel' => [
                'channel' => 'MOBILEMONEY',
                'provider' => $provider,
                'walletID' => $walletID,
                'callbackUrl' => $callbackUrl,
            ],
        ];

        try {
            $caBundle = config('services.maishapay.ca_bundle');
            if (!$caBundle && PHP_OS_FAMILY === 'Windows') {
                $caBundle = 'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt';
            }

            return Http::withOptions(['verify' => $caBundle ?: true])
                ->retry(2, 500)
                ->asJson()
                ->acceptJson()
                ->connectTimeout(8)
                ->timeout((int) config('services.maishapay.timeout', 20))
                ->post($this->apiBaseUrl() . '/collect/v2/store/mobileMoney', $payload);
        } catch (ConnectionException $exception) {
            // Le contrôleur transforme cette exception en réponse 503 lisible.
            throw new ConnectionException('MaishaPay est temporairement indisponible ou son domaine DNS est inaccessible.', $exception->getCode(), $exception);
        }
    }

    private function apiBaseUrl(): string
    {
        $baseUrl = rtrim((string) config('services.maishapay.api_url'), '/');

        return str_ends_with($baseUrl, '/api') ? $baseUrl : $baseUrl . '/api';
    }
}
