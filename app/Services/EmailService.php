<?php

namespace App\Services;

use App\Models\Commande;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;

class EmailService //class pour le service mail
{
    public function envoyerBienvenue(User $user)
    {
        try {
            if (!$user->email) {
                Log::warning("Email bienvenue non envoye : utilisateur sans email");
                return false;
            }

            $subject = "Bienvenue sur ShopPro !";
            $body = "Bonjour {$user->nom},\n\nBienvenue sur ShopPro ! Nous sommes ravis de vous compter parmi nos clients.\n\nDecouvrez nos produits de qualite et profitez de nos offres exclusives.\n\nCordialement,\nL'equipe ShopPro";
            $html = View::make('emails.welcome', ['user' => $user])->render();
            $this->envoyer($user->email, $subject, $html, $body);

            Log::info("Email bienvenue envoye a {$user->email}");
            return true;
        } catch (\Throwable $e) {
            Log::error("Erreur email bienvenue : " . $e->getMessage());
            return false;
        }
    }

    public function envoyer2FA($user, $code)
    {
        try {
            if (!$user->email) {
                Log::warning("Email 2FA non envoye : utilisateur sans email");
                return false;
            }

            $subject = "Code de verification 2FA - ShopPro";
            $body = "Bonjour {$user->nom},\n\nVotre code de verification a deux facteurs est : {$code}\n\nCe code expire dans 10 minutes.\n\nSi vous n'avez pas demande ce code, ignorez cet email.\n\nCordialement,\nL'equipe ShopPro";

            $this->envoyer($user->email, $subject, nl2br(e($body)), $body);

            Log::info("Email 2FA envoye a {$user->email}");
            return true;
        } catch (\Throwable $e) {
            Log::error("Erreur email 2FA : " . $e->getMessage());
            return false;
        }
    }

    public function envoyerFacture(Commande $commande)
    {
        try {
            $client = $commande->utilisateur;
            if (!$client || !$client->email) {
                Log::warning("Facture non envoyee : client sans email");
                return false;
            }

            $subject = "Facture - Commande " . $commande->numero_commande;
            
            $body = "Bonjour {$client->nom},\n\n";
            $body .= "Voici votre facture pour la commande {$commande->numero_commande}.\n\n";
            $body .= "DETAILS DE LA COMMANDE :\n";
            $body .= "========================\n\n";
            
            foreach ($commande->articles as $article) {
                $body .= "- {$article->produit_nom} x{$article->quantite} : " . number_format($article->prix_total, 2) . " USD\n";
            }
            
            $body .= "\nSous-total : " . number_format((float) $commande->montant_total, 2) . " USD\n";
            $body .= "Livraison : " . number_format((float) $commande->frais_livraison, 2) . " USD\n";
            
            if ($commande->reduction > 0) {
                $body .= "Reduction : -" . number_format((float) $commande->reduction, 2) . " USD\n";
            }
            
            $total = (float) $commande->montant_total + (float) $commande->frais_livraison - (float) $commande->reduction;
            $body .= "\nTOTAL : " . number_format($total, 2) . " USD\n";
            
            $body .= "\nMerci pour votre confiance !\n\nCordialement,\nL'equipe ShopPro";

            $html = View::make('emails.order-invoice', [
                'commande' => $commande->load(['articles.produit', 'utilisateur', 'adresseLivraison', 'paiement']),
                'invoiceUrl' => rtrim((string) config('app.frontend_url'), '/') . '/paiement/succes/' . $commande->numero_commande,
                'qrCodeUrl' => 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . rawurlencode(rtrim((string) config('app.frontend_url'), '/') . '/paiement/succes/' . $commande->numero_commande),
            ])->render();
            $this->envoyer($client->email, $subject, $html, $body);

            Log::info("Facture envoyee a {$client->email} pour commande {$commande->numero_commande}");
            return true;
        } catch (\Throwable $e) {
            Log::error("Erreur facture : " . $e->getMessage());
            return false;
        }
    }

    public function envoyerConfirmationCommande(Commande $commande)
    {
        try {
            $client = $commande->utilisateur;
            if (!$client || !$client->email) {
                Log::warning("Confirmation commande non envoyee : client sans email");
                return false;
            }

            $subject = "Confirmation de commande - " . $commande->numero_commande;
            
            $body = "Bonjour {$client->nom},\n\n";
            $body .= "Votre commande {$commande->numero_commande} a ete enregistree avec succes !\n\n";
            $body .= "REFERENCE : {$commande->numero_commande}\n";
            $body .= "MONTANT TOTAL : " . number_format($commande->montant_total + $commande->frais_livraison - $commande->reduction, 2) . " USD\n";
            $body .= "STATUT : En attente de paiement\n\n";
            $body .= "Prochaine etape : Effectuez le paiement pour confirmer votre commande.\n\n";
            $body .= "Merci pour votre confiance !\n\nCordialement,\nL'equipe ShopPro";

            $html = View::make('emails.order-confirmation', [
                'commande' => $commande->load(['articles.produit', 'utilisateur', 'adresseLivraison']),
            ])->render();
            $this->envoyer($client->email, $subject, $html, $body);

            Log::info("Confirmation commande envoyee a {$client->email}");
            return true;
        } catch (\Throwable $e) {
            Log::error("Erreur confirmation commande : " . $e->getMessage());
            return false;
        }
    }

    public function envoyerNotificationStatut(Commande $commande, string $nouveauStatut)
    {
        try {
            $client = $commande->utilisateur;
            if (!$client || !$client->email) {
                return false;
            }

            $subject = "Mise a jour de votre commande " . $commande->numero_commande;
            $body = "Bonjour {$client->nom},\n\nLe statut de votre commande {$commande->numero_commande} a ete mis a jour : {$nouveauStatut}\n\nCordialement,\nL'equipe ShopPro";

            $this->envoyer($client->email, $subject, nl2br(e($body)), $body);

            return true;
        } catch (\Throwable $e) {
            Log::error("Erreur notification statut : " . $e->getMessage());
            return false;
        }
    }

    public function envoyerTestFacture(string $email): void
    {
        $subject = 'Facture de test ShopPro';
        $text = "Bonjour,\n\nCeci est une facture de test ShopPro.\n\nProduit de démonstration x1 : 100,00 USD\nLivraison : 0,00 USD\nTOTAL : 100,00 USD\n\nMerci.";
        $html = '<!doctype html><html lang="fr"><body style="font-family:Arial,sans-serif;color:#171717">'
            . '<h1>ShopPro</h1><h2>Facture de test</h2>'
            . '<p>Ceci est une facture de démonstration envoyée depuis l’environnement local.</p>'
            . '<table style="border-collapse:collapse;width:100%"><tr><th style="text-align:left;border-bottom:1px solid #ddd;padding:8px">Article</th><th style="text-align:right;border-bottom:1px solid #ddd;padding:8px">Montant</th></tr>'
            . '<tr><td style="padding:8px">Produit de démonstration × 1</td><td style="text-align:right;padding:8px">100,00 USD</td></tr>'
            . '<tr><td style="padding:8px"><strong>Total</strong></td><td style="text-align:right;padding:8px"><strong>100,00 USD</strong></td></tr></table>'
            . '</body></html>';

        $this->envoyer($email, $subject, $html, $text);
    }

    private function envoyer(string $email, string $subject, string $html, string $text): void
    {
        $apiKey = config('services.brevo.api_key');

        if ($apiKey) {
            $http = Http::withOptions([
                // Utilise le certificat système si aucun bundle local n’est configuré.
                'verify' => env('BREVO_CA_BUNDLE') ?: true,
            ])->withHeaders([
                'accept' => 'application/json',
                'api-key' => $apiKey,
                'content-type' => 'application/json',
            ])->post(config('services.brevo.api_url'), [
                'sender' => [
                    'name' => config('mail.from.name'),
                    'email' => config('mail.from.address'),
                ],
                'to' => [['email' => $email]],
                'subject' => $subject,
                'htmlContent' => $html,
                'textContent' => $text,
            ])->throw();
            return;
        }

        Mail::html($html, function ($message) use ($email, $subject) {
            $message->to($email)->subject($subject);
        });
    }
}
