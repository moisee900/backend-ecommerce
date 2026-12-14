<?php

namespace Tests\Feature;

use App\Models\Commande;
use App\Services\MaishaPayService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MaishaPayMobileMoneyTest extends TestCase
{
    public function test_sandbox_mobile_money_request_is_sent_to_the_entered_wallet(): void
    {
        config([
            'services.maishapay.env' => 'sandbox',
            'services.maishapay.api_url' => 'https://sandbox-gateway.example/api',
            'services.maishapay.public_key' => 'MP-SBPK-test-public',
            'services.maishapay.secret_key' => 'MP-SBSK-test-secret',
            'services.maishapay.timeout' => 1,
            'app.url' => 'https://shop.example',
        ]);

        Http::fake([
            'sandbox-gateway.example/api/collect/v2/store/mobileMoney' => Http::response([
                'status_code' => 202,
                'transactionStatus' => 'PENDING',
                'transactionId' => 12345,
                'originatingTransactionId' => 'SHOP-REFERENCE',
            ], 202),
        ]);

        $commande = new Commande();
        $commande->setRelation('utilisateur', (object) [
            'nom' => 'Client test',
            'email' => 'client@example.test',
        ]);

        $response = app(MaishaPayService::class)->initierMobileMoney(
            $commande,
            'SHOP-REFERENCE',
            25.0,
            0,
            'MP-SBPK-test-public',
            'MP-SBSK-test-secret',
            'ORANGE',
            '+243812345678'
        );

        $this->assertSame(202, $response->status());
        Http::assertSent(function ($request) {
            return $request->url() === 'https://sandbox-gateway.example/api/collect/v2/store/mobileMoney'
                && $request['gatewayMode'] === 0
                && $request['paymentChannel']['provider'] === 'ORANGE'
                && $request['paymentChannel']['walletID'] === '+243812345678'
                && str_starts_with($request['publicApiKey'], 'MP-SBPK-')
                && str_starts_with($request['secretApiKey'], 'MP-SBSK-');
        });
    }
}
