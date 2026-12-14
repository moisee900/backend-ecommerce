<?php

namespace App\Console\Commands;

use App\Services\EmailService;
use Illuminate\Console\Command;
use Throwable;

class SendTestInvoice extends Command
{
    protected $signature = 'mail:invoice-test {email : Adresse destinataire de la facture de test}';

    protected $description = 'Envoie une facture de test via le transport e-mail configure';

    public function handle(EmailService $emailService): int
    {
        $email = filter_var((string) $this->argument('email'), FILTER_VALIDATE_EMAIL);

        if (!$email) {
            $this->error('Adresse e-mail invalide.');
            return self::FAILURE;
        }

        try {
            $emailService->envoyerTestFacture($email);
            $this->info("Facture de test envoyee a {$email}.");
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $safeMessage = preg_replace('/xkeysib-[^\s]+/', '[secret masque]', $exception->getMessage()) ?: 'Erreur inconnue';
            $this->error('Echec de l’envoi : ' . $safeMessage);
            return self::FAILURE;
        }
    }
}
