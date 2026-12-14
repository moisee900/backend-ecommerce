<?php

namespace Tests\Feature;

use Tests\TestCase;

class MailConfigurationTest extends TestCase
{
    public function test_test_email_command_refuses_non_delivery_mailers(): void
    {
        config(['mail.default' => 'log']);

        $this->artisan('mail:test', ['email' => 'vitalheritier1@gmail.com'])
            ->expectsOutputToContain('aucun message ne sera envoyé')
            ->assertExitCode(1);
    }

    public function test_test_email_command_rejects_invalid_addresses(): void
    {
        config(['mail.default' => 'smtp']);

        $this->artisan('mail:test', ['email' => 'adresse-invalide'])
            ->expectsOutputToContain('Adresse e-mail invalide')
            ->assertExitCode(1);
    }
}
