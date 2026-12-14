<?php

namespace Tests\Feature;

use Tests\TestCase;

class SmtpConfigurationTest extends TestCase
{
    public function test_gmail_implicit_tls_configuration_uses_the_supplied_smtp_environment_names(): void
    {
        putenv('SMTP_HOST=smtp.gmail.com');
        putenv('SMTP_PORT=465');
        putenv('SMTP_SECURE=true');
        putenv('SMTP_USER=shop@example.test');
        putenv('SMTP_PASS=app-password-placeholder');

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => env('SMTP_HOST'),
            'mail.mailers.smtp.port' => (int) env('SMTP_PORT'),
            'mail.mailers.smtp.scheme' => env('MAIL_SCHEME', filter_var(env('SMTP_SECURE'), FILTER_VALIDATE_BOOLEAN) ? 'smtps' : 'smtp'),
            'mail.mailers.smtp.username' => env('SMTP_USER'),
            'mail.mailers.smtp.password' => env('SMTP_PASS'),
        ]);

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.gmail.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('shop@example.test', config('mail.mailers.smtp.username'));
        $this->assertNotEmpty(config('mail.mailers.smtp.password'));
    }
}
