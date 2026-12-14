<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\Paiement;
use App\Services\EmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    /** Compatibilité avec les routes admin/orders existantes. */
    public function adminOrders(Request $request)
    {
        return $this->index($request);
    }

    public function index(Request $request)
    {
        try {
            $query = Commande::with(['utilisateur', 'adresseLivraison', 'articles', 'paiement']);

            if ($request->has('statut') && $request->statut) {
                $query->where('statut', $request->statut);
            }

            if ($request->has('statut_paiement') && $request->statut_paiement) {
                $query->where('statut_paiement', $request->statut_paiement);
            }

            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where('numero_commande', 'like', '%' . $search . '%');
            }

            $commandes = $query->latest()->paginate(20);

            $formatted = $commandes->getCollection()->map(function($c) {
                return [
                    'id' => (int) $c->id,
                    'numero_commande' => $c->numero_commande,
                    'utilisateur' => $c->utilisateur ? [
                        'id' => (int) $c->utilisateur->id,
                        'nom' => $c->utilisateur->nom,
                        'email' => $c->utilisateur->email,
                        'telephone' => $c->utilisateur->telephone,
                    ] : null,
                    'montant_total' => (float) $c->montant_total,
                    'frais_livraison' => (float) $c->frais_livraison,
                    'reduction' => (float) $c->reduction,
                    'total_final' => (float) $c->montant_total + (float) $c->frais_livraison - (float) $c->reduction,
                    'statut' => $c->statut,
                    'statut_paiement' => $c->statut_paiement,
                    'montant_paye' => (float) ($c->montant_paye ?? 0),
                    'montant_restant' => (float) ($c->montant_restant ?? 0),
                    'methode_paiement' => $c->paiement ? $c->paiement->methode : null,
                    'nombre_articles' => $c->articles ? $c->articles->count() : 0,
                    'date_creation' => $c->created_at ? $c->created_at->format('d/m/Y H:i') : '',
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $formatted,
                'pagination' => [
                    'total' => (int) $commandes->total(),
                    'per_page' => (int) $commandes->perPage(),
                    'current_page' => (int) $commandes->currentPage(),
                    'last_page' => (int) $commandes->lastPage(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Admin OrderController error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function show($numeroCommande)
    {
        try {
            $commande = Commande::where('numero_commande', $numeroCommande)
                ->with(['utilisateur', 'adresseLivraison', 'articles.produit', 'paiement'])
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'data' => $commande
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function changeStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'statut' => 'required|string',
            ]);

            $commande = Commande::findOrFail($id);
            $commande->update(['statut' => $request->statut]);

            return response()->json([
                'success' => true,
                'message' => 'Statut mis a jour',
                'data' => $commande
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function collectBalance(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'mode_paiement' => 'required|string|in:especes,maishapay,orange_money,airtel_money,mpesa',
                'montant' => 'nullable|numeric|min:0.01',
            ]);

            $commande = DB::transaction(function () use ($id, $validated): Commande {
                $commande = Commande::whereKey($id)->lockForUpdate()->firstOrFail();
                $restant = (float) ($commande->montant_restant ?? 0);

                if ($restant <= 0 || $commande->statut_paiement === 'paye') {
                    abort(422, 'Le solde de cette commande est deja regle.');
                }

                $montant = (float) ($validated['montant'] ?? $restant);
                if (abs($montant - $restant) > 0.01) {
                    abort(422, 'Le montant encaisse doit correspondre au solde restant.');
                }

                $total = (float) $commande->montant_total
                    + (float) $commande->frais_livraison
                    - (float) $commande->reduction;

                $commande->update([
                    'statut_paiement' => 'paye',
                    'montant_paye' => $total,
                    'montant_restant' => 0,
                    'solde_paye_le' => now(),
                    'mode_paiement_solde' => $validated['mode_paiement'],
                ]);

                $paiement = Paiement::firstOrNew(['commande_id' => $commande->id]);
                $details = (array) ($paiement->details_paiement ?? []);
                $paiement->fill([
                    'methode' => $validated['mode_paiement'],
                    'montant' => $montant,
                    'tranche' => 'solde',
                    'statut' => 'succes',
                    'paye_le' => now(),
                    'details_paiement' => array_merge($details, ['solde_encaisse_a_la_livraison' => true]),
                ]);
                $paiement->save();

                return $commande->fresh(['utilisateur', 'articles.produit', 'adresseLivraison', 'paiement']);
            });

            app(EmailService::class)->envoyerFacture($commande);
            app(EmailService::class)->envoyerNotificationStatut($commande, 'solde_regle_a_la_livraison');
            if ($commande->utilisateur_id) {
                app(\App\Services\NotificationService::class)->envoyer(
                    $commande->utilisateur_id,
                    'Solde réglé à la livraison',
                    'Le solde de votre commande a été enregistré. Merci pour votre achat.',
                    'paiement',
                    '/commandes'
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Solde encaisse et commande integralement payee.',
                'data' => $commande,
            ]);
        } catch (\Throwable $e) {
            Log::error('Admin OrderController collectBalance: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $e->getCode() >= 400 && $e->getCode() < 500 ? $e->getCode() : 500);
        }
    }
}
