<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Paiement;
use App\Services\EmailService;
use App\Services\MaishaPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MaishaPayController extends Controller
{
    /**
     * Initier un paiement MaishaPay
     */
    public function initier(Request $request, $numeroCommande)
    {
        try {
            // Accepte les formats locaux congolais et les convertit en format international.
            $wallet = preg_replace('/[\s\-().]/', '', (string) $request->input('walletID', ''));
            if (str_starts_with($wallet, '0')) {
                $wallet = '+243' . substr($wallet, 1);
            } elseif (str_starts_with($wallet, '243')) {
                $wallet = '+' . $wallet;
            }
            $request->merge(['walletID' => $wallet]);

            $validated = $request->validate([
                'provider' => ['required', Rule::in(['ORANGE', 'AIRTEL', 'MPESA'])],
                'walletID' => ['required', 'regex:/^\+[1-9]\d{7,14}$/'],
            ]);

            $commande = Commande::where('numero_commande', $numeroCommande)
                ->where('utilisateur_id', Auth::id())
                ->with(['articles.produit', 'adresseLivraison'])
                ->first();

            if (!$commande) {
                return response()->json([
                    'success' => false,
                    'message' => 'Commande non trouvee'
                ], 404);
            }

            if ($commande->statut_paiement === 'paye') {
                return response()->json([
                    'success' => false,
                    'message' => 'Cette commande est deja payee'
                ], 400);
            }

            $montantTotal = (float) $commande->montant_total
                + (float) $commande->frais_livraison
                - (float) $commande->reduction;
            $montantPaye = (float) ($commande->montant_paye ?? 0);
            $montantRestant = max(0, round($montantTotal - $montantPaye, 2));
            $tranche = $montantPaye > 0 ? 'solde' : 'acompte';
            $montant = $tranche === 'acompte'
                ? round($montantTotal * 0.5, 2)
                : $montantRestant;

            if ($montantRestant <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cette commande est deja integralement payee',
                ], 400);
            }

            $publicKey = config('services.maishapay.public_key');
            $secretKey = config('services.maishapay.secret_key');
            $env = strtolower((string) config('services.maishapay.env', 'sandbox'));
            $gatewayMode = $env === 'live' || $env === 'production' ? 1 : 0;
            $expectedPublicPrefix = $gatewayMode === 0 ? 'MP-SBPK-' : 'MP-LIVEPK-';
            $expectedSecretPrefix = $gatewayMode === 0 ? 'MP-SBSK-' : 'MP-LIVESK-';

            if (!$publicKey || !$secretKey
                || !str_starts_with($publicKey, $expectedPublicPrefix)
                || !str_starts_with($secretKey, $expectedSecretPrefix)) {
                Log::error('Configuration MaishaPay manquante');
                return response()->json([
                    'success' => false,
                    'message' => 'Les clés MaishaPay configurées ne correspondent pas au mode ' . ($gatewayMode === 0 ? 'Sandbox' : 'Live') . '. Vérifiez les deux clés côté backend.'
                ], 500);
            }

            if ($montant < 0.5) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le montant minimum MaishaPay pour un paiement USD est de 0,50 USD.',
                ], 422);
            }

            // L’API MaishaPay demande une référence marchande unique que nous pouvons
            // ensuite vérifier côté serveur avant de confirmer la commande.
            $transactionRef = 'SHOP-' . Str::upper(Str::random(20));

            $paiement = Paiement::updateOrCreate(
                ['commande_id' => $commande->id],
                [
                    'methode' => 'maishapay',
                    'montant' => $montant,
                    'tranche' => $tranche,
                    'statut' => 'en_attente',
                    'reference_transaction' => $transactionRef,
                ]
            );

            $gatewayResponse = app(MaishaPayService::class)->initierMobileMoney(
                $commande,
                $transactionRef,
                $montant,
                $gatewayMode,
                $publicKey,
                $secretKey,
                $validated['provider'],
                $validated['walletID']
            );

            if (!$gatewayResponse->successful()) {
                $paiement->update(['statut' => 'echoue']);
                Log::warning('MaishaPay a refusé la demande de paiement', [
                    'http_status' => $gatewayResponse->status(),
                    'reference' => $transactionRef,
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'MaishaPay n’a pas accepté la demande. Vérifiez le numéro, le mode Sandbox et les clés, puis réessayez.',
                ], 502);
            }

            $gatewayData = $gatewayResponse->json();
            $gatewayStatus = strtoupper(trim((string) ($gatewayData['transactionStatus'] ?? $gatewayData['data']['transactionStatus'] ?? '')));
            $paiement->update([
                'id_transaction_fournisseur' => isset($gatewayData['transactionId']) || isset($gatewayData['data']['transactionId'])
                    ? (string) ($gatewayData['transactionId'] ?? $gatewayData['data']['transactionId'])
                    : null,
                'details_paiement' => [
                    'provider' => $validated['provider'],
                    'walletID' => $validated['walletID'],
                    'gatewayMode' => $gatewayMode,
                    'originatingTransactionId' => $gatewayData['originatingTransactionId'] ?? $gatewayData['data']['originatingTransactionId'] ?? $transactionRef,
                ],
            ]);

            if (in_array($gatewayStatus, ['SUCCESS', 'FAILED'], true)) {
                $this->synchroniserStatutMaishaPay($paiement, $commande);
            }
            $paiement->refresh();
            $statutLocal = $commande->fresh()->statut_paiement === 'partiel'
                ? 'partiel'
                : (in_array($paiement->statut, ['paye', 'succes'], true) ? 'paye'
                : ($paiement->statut === 'echoue' ? 'echoue' : 'en_attente'));

            return response()->json([
                'success' => true,
                'message' => 'Demande de paiement envoyée. Confirmez-la sur votre téléphone.',
                'data' => [
                    'gatewayMode' => $gatewayMode,
                    'statut' => $statutLocal,
                    'transactionReference' => $transactionRef,
                    'commande' => [
                        'id' => $commande->id,
                        'numero_commande' => $commande->numero_commande,
                        'montant' => $montant,
                        'tranche' => $tranche,
                        'montant_restant' => $montantRestant,
                    ],
                    'fournisseur' => $validated['provider'],
                ]
            ], 202);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::warning('MaishaPay indisponible: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'MaishaPay est temporairement indisponible. Vérifiez votre connexion Internet ou réessayez dans quelques minutes.',
                'code' => 'MAISHAPAY_UNAVAILABLE',
            ], 503);
        } catch (\Exception $e) {
            Log::error('MaishaPayController@initier: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Verifier le statut d un paiement
     */
    public function verifier($numeroCommande)
    {
        try {
            $commande = Commande::where('numero_commande', $numeroCommande)
                ->where('utilisateur_id', Auth::id())
                ->first();

            if (!$commande) {
                return response()->json([
                    'success' => false,
                    'message' => 'Commande non trouvee'
                ], 404);
            }

            $paiement = Paiement::where('commande_id', $commande->id)->first();

            if (!$paiement) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun paiement trouve'
                ], 404);
            }

            if ($paiement->statut === 'en_attente') {
                $this->synchroniserStatutMaishaPay($paiement, $commande);
                $paiement->refresh();
                $commande->refresh();
            }

            $statutVerifie = $commande->statut_paiement === 'partiel'
                ? 'partiel'
                : (in_array($paiement->statut, ['paye', 'succes'], true) ? 'paye'
                : ($paiement->statut === 'echoue' ? 'echoue' : 'en_attente'));

            return response()->json([
                'success' => true,
                'data' => [
                    'statut' => $statutVerifie,
                    'montant' => (float) $paiement->montant,
                    'montant_paye' => (float) ($commande->montant_paye ?? 0),
                    'montant_restant' => (float) ($commande->montant_restant ?? 0),
                    'tranche' => $paiement->tranche,
                    'date_paiement' => $paiement->paye_le,
                    'reference' => $paiement->reference_transaction,
                    'commande_statut' => $commande->statut,
                    'commande_statut_paiement' => $commande->statut_paiement,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('MaishaPayController@verifier: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Webhook MaishaPay (notification serveur a serveur)
     */
    public function notify(Request $request)
    {
        try {
            $payload = $request->validate([
                'originatingTransactionId' => ['nullable', 'string', 'max:100'],
                'transactionReference' => ['nullable', 'string', 'max:100'],
                'transactionRefId' => ['nullable', 'string', 'max:100'],
                'transactionStatus' => ['nullable', 'string', 'max:30'],
            ]);

            $reference = $payload['originatingTransactionId']
                ?? $payload['transactionReference']
                ?? $payload['transactionRefId']
                ?? null;
            if (!$reference) {
                return response()->json(['success' => false, 'message' => 'Référence de transaction absente'], 422);
            }

            $paiement = Paiement::where('reference_transaction', $reference)
                ->orWhere('id_transaction_fournisseur', $reference)
                ->first();
            if (!$paiement) {
                return response()->json(['success' => false, 'message' => 'Paiement inconnu'], 404);
            }

            if ($paiement->commande) {
                $this->synchroniserStatutMaishaPay($paiement, $paiement->commande);
            }

            return response()->json(['success' => true, 'message' => 'Notification reçue; statut revérifié auprès de MaishaPay.']);

        } catch (\Exception $e) {
            Log::error('MaishaPay webhook error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Callback retour utilisateur (redirige vers frontend)
     */
    public function callback(Request $request)
    {
        $reference = $request->input('originatingTransactionId')
            ?? $request->input('transactionReference')
            ?? $request->input('transactionRefId');
        $paiement = Paiement::where('reference_transaction', $reference)
            ->orWhere('id_transaction_fournisseur', $reference)
            ->with('commande')
            ->first();
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/') ?: 'http://localhost:3000';

        if (!$paiement || !$paiement->commande) {
            return redirect($frontendUrl . '/commandes?payment=error');
        }

        $this->synchroniserStatutMaishaPay($paiement, $paiement->commande);
        $paiement->refresh();

        if (in_array($paiement->statut, ['paye', 'succes'], true)) {
            return redirect($frontendUrl . '/paiement/succes/' . $paiement->commande->numero_commande);
        }

        return redirect($frontendUrl . '/paiement/retour/' . $paiement->commande->numero_commande);
    }

    /** Vérifie le statut auprès de l’API MaishaPay, jamais à partir du callback seul. */
    private function synchroniserStatutMaishaPay(Paiement $paiement, Commande $commande): void
    {
        $publicKey = config('services.maishapay.public_key');
        $secretKey = config('services.maishapay.secret_key');
        $baseUrl = $this->maishaPayApiBaseUrl();
        $env = strtolower((string) config('services.maishapay.env', 'sandbox'));
        $gatewayMode = $env === 'live' || $env === 'production' ? 1 : 0;
        $expectedPublicPrefix = $gatewayMode === 0 ? 'MP-SBPK-' : 'MP-LIVEPK-';
        $expectedSecretPrefix = $gatewayMode === 0 ? 'MP-SBSK-' : 'MP-LIVESK-';

        if (!$publicKey || !$secretKey || !$paiement->reference_transaction || !$baseUrl
            || !str_starts_with($publicKey, $expectedPublicPrefix)
            || !str_starts_with($secretKey, $expectedSecretPrefix)) {
            return;
        }

        try {
            $response = Http::asJson()
                ->acceptJson()
                ->timeout((int) config('services.maishapay.timeout', 30))
                ->post($baseUrl . '/transaction/rest/v2/check?useRef=1', [
                    'gatewayMode' => $gatewayMode,
                    'publicApiKey' => $publicKey,
                    'secretApiKey' => $secretKey,
                    'transactionId' => $paiement->reference_transaction,
                ]);

            if (!$response->successful()) {
                Log::warning('Vérification MaishaPay indisponible', [
                    'http_status' => $response->status(),
                    'reference' => $paiement->reference_transaction,
                ]);
                return;
            }

            $result = $response->json();
            $status = strtoupper(trim((string) ($result['transactionStatus'] ?? $result['data']['transactionStatus'] ?? $result['status'] ?? '')));
            $providerId = $result['transactionId'] ?? $result['data']['transactionId'] ?? null;

            if ($status === 'SUCCESS') {
                $amount = $result['order']['cost']['amount']
                    ?? $result['cost']['amount']
                    ?? $result['data']['order']['cost']['amount']
                    ?? $result['data']['cost']['amount']
                    ?? $result['data']['amount']
                    ?? null;
                $currency = $result['order']['cost']['currency']
                    ?? $result['cost']['currency']
                    ?? $result['data']['order']['cost']['currency']
                    ?? $result['data']['cost']['currency']
                    ?? $result['data']['currency']
                    ?? null;
                $expectedAmount = (float) $paiement->montant;

                if ($amount === null || abs($expectedAmount - (float) $amount) > 0.01 || strtoupper((string) $currency) !== 'USD') {
                    Log::warning('Réponse MaishaPay incohérente avec la commande', [
                        'reference' => $paiement->reference_transaction,
                    ]);
                    return;
                }

                if ($providerId) {
                    $paiement->update(['id_transaction_fournisseur' => (string) $providerId]);
                }
                $this->confirmerPaiement($paiement, $commande);
            } elseif ($status === 'FAILED') {
                $paiement->update(['statut' => 'echoue']);
            }
        } catch (\Throwable $e) {
            Log::warning('Erreur lors de la vérification MaishaPay', [
                'reference' => $paiement->reference_transaction,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Confirmer le paiement et mettre a jour la commande
     */
    private function confirmerPaiement(Paiement $paiement, Commande $commande): void
    {
        $confirmedNow = DB::transaction(function () use ($paiement, $commande) {
            $lockedCommande = Commande::whereKey($commande->id)->lockForUpdate()->first();
            if (!$lockedCommande || $lockedCommande->statut_paiement === 'paye') {
                return false;
            }

            $totalCommande = (float) $lockedCommande->montant_total
                + (float) $lockedCommande->frais_livraison
                - (float) $lockedCommande->reduction;
            $dejaPaye = (float) ($lockedCommande->montant_paye ?? 0);
            $nouveauMontantPaye = min($totalCommande, round($dejaPaye + (float) $paiement->montant, 2));
            $montantRestant = max(0, round($totalCommande - $nouveauMontantPaye, 2));
            $details = (array) ($paiement->details_paiement ?? []);

            $paiement->update([
                'statut' => 'succes',
                'paye_le' => $paiement->paye_le ?: now(),
                'details_paiement' => array_merge($details, [
                    'stock_reserve' => (bool) ($details['stock_reserve'] ?? false),
                ]),
            ]);

            $lockedCommande->update([
                'statut_paiement' => $montantRestant > 0 ? 'partiel' : 'paye',
                'statut' => 'confirmee',
                'montant_paye' => $nouveauMontantPaye,
                'montant_restant' => $montantRestant,
                'solde_paye_le' => $montantRestant > 0 ? null : now(),
            ]);

            if (!($details['stock_reserve'] ?? false)) {
                foreach ($lockedCommande->articles()->with('produit')->get() as $article) {
                    if ($article->produit) {
                        $stockActuel = (int) $article->produit->quantite_stock;
                        $article->produit->update([
                            'quantite_stock' => max(0, $stockActuel - (int) $article->quantite),
                        ]);
                    }
                }

                $paiement->update(['details_paiement' => array_merge($details, ['stock_reserve' => true])]);
            }

            return true;
        });

        if (!$confirmedNow) {
            return;
        }

        try {
            if ($commande->utilisateur && $commande->utilisateur->email) {
                app(EmailService::class)->envoyerFacture($commande->load(['articles.produit', 'utilisateur', 'adresseLivraison', 'paiement']));
            }
            if ($commande->utilisateur_id) {
                app(\App\Services\NotificationService::class)->envoyer(
                    $commande->utilisateur_id,
                    $commande->montant_restant > 0 ? 'Acompte confirmé' : 'Paiement confirmé',
                    $commande->montant_restant > 0
                        ? 'Votre acompte est confirmé. Le solde sera réglé à la livraison.'
                        : 'Votre commande est intégralement payée et confirmée.',
                    'paiement',
                    '/commandes'
                );
            }
        } catch (\Throwable $e) {
            Log::error('Erreur envoi facture: ' . $e->getMessage());
        }
    }

    private function maishaPayApiBaseUrl(): string
    {
        $baseUrl = rtrim((string) config('services.maishapay.api_url'), '/');

        return str_ends_with($baseUrl, '/api') ? $baseUrl : $baseUrl . '/api';
    }

}
