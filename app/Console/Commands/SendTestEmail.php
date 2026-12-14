<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendTestEmail extends Command
{
    protected $signature = 'mail:test {email : Adresse destinataire du message de test}';

    protected $description = 'Envoie un e-mail de diagnostic via le transport configuré';

    public function handle(): int
    {
        $recipient = filter_var((string) $this->argument('email'), FILTER_VALIDATE_EMAIL);
        if (!$recipient) {
            $this->error('Adresse e-mail invalide.');
            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        if ($mailer === 'log' && config('mail.mailers.smtp.host') === 'smtp.gmail.com'
            && filled(config('mail.mailers.smtp.username'))
            && filled(config('mail.mailers.smtp.password'))) {
            $mailer = 'smtp';
        }

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->error("Le transport e-mail est configuré en mode {$mailer}; aucun message ne sera envoyé. Configurez un vrai transport SMTP/API.");
            return self::FAILURE;
        }

        if (!config('mail.from.address')) {
            $this->error('Adresse expéditeur manquante dans la configuration mail.');
            return self::FAILURE;
        }

        if ($mailer === 'smtp' && (!config('mail.mailers.smtp.host') || !config('mail.mailers.smtp.username') || !config('mail.mailers.smtp.password'))) {
            $this->error('Configuration SMTP incomplète. Renseignez l’hôte, l’utilisateur et le mot de passe dans les variables du backend.');
            return self::FAILURE;
        }

        $subject = 'Test de livraison e-mail — ' . config('app.name', 'ShopPro');
        $body = implode("\n", [
            'Bonjour,',
            '',
            'Ceci est un message de test du service e-mail de ' . config('app.name', 'ShopPro') . '.',
            'Le test a été exécuté le ' . now()->toDateTimeString() . ' (' . config('app.timezone', 'UTC') . ').',
            '',
            'Si vous recevez ce message, le transport configuré a accepté l’envoi.',
        ]);

        try {
            if ($mailer === 'smtp') {
                config(['mail.default' => 'smtp']);
                Mail::purge('smtp');
            }

            Mail::raw($body, function ($message) use ($recipient, $subject): void {
                $message->to($recipient)->subject($subject);
            });
        } catch (Throwable $exception) {
            // Ne pas journaliser l’exception brute : certains transports y incluent des détails sensibles.
            Log::error('Échec du test d’envoi e-mail.', ['exception' => $exception::class]);
            $this->error('Échec de l’envoi. Vérifiez le transport, le serveur SMTP, le port, TLS et les identifiants dans les variables du serveur. Aucun secret n’a été affiché.');
            return self::FAILURE;
        }

        $this->info("Le transport {$mailer} a accepté le message destiné à {$recipient}.");
        $this->comment('Vérifiez la boîte de réception et les courriers indésirables. Cette confirmation ne garantit pas la livraison finale.');

        return self::SUCCESS;
    }
}
