<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestMail extends Command
{
    protected $signature = 'mail:test
        {email : Dirección de correo que recibirá la prueba}
        {--from= : Remitente alternativo (debe estar verificado en Postmark)}';

    protected $description = 'Envía un correo de prueba para comprobar la configuración SMTP (Postmark, etc.)';

    public function handle(): int
    {
        $to = (string) $this->argument('email');
        $from = $this->option('from') ?: (string) config('mail.from.address');
        $mailer = (string) config('mail.default');

        $this->info("Mailer activo: {$mailer}");
        $this->line('Remitente: '.$from);
        $this->line('Asunto: Prueba de correo · '.config('mail.from.name'));

        if ($mailer === 'log') {
            $this->warn('MAIL_MAILER=log: el correo NO se envía, se escribe en storage/logs/laravel.log.');
            $this->line('Para enviarlo de verdad: cambia MAIL_MAILER a smtp en .env y pega tus credenciales de Brevo.');
        } elseif ($mailer === 'smtp') {
            $this->line('Servidor: '.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port'));
            $login = (string) config('mail.mailers.smtp.username');
            $this->line('Usuario: '.(str_contains($login, 'tu_email_de_acceso') ? '⚠ AÚN NO HAS PEGADO TU EMAIL DE BREVO' : $login));
            $key = (string) config('mail.mailers.smtp.password');
            $this->line('SMTP key: '.(str_contains($key, 'TU_SMTP_KEY') ? '⚠ AÚN NO HAS PEGADO TU SMTP KEY' : 'configurada ('.mb_substr($key, 0, 4).'…)'));
        }

        $body = implode("\n", [
            'Hola,',
            '',
            'Este es un correo de prueba enviado desde Amaranta Gótico para comprobar que el envío funciona.',
            'Si lo estás recibiendo, la configuración es correcta.',
            '',
            'Un saludo,',
            'Amaranta Gótico',
        ]);

        try {
            Mail::raw($body, function ($message) use ($to, $from) {
                $message->to($to)
                    ->subject('Prueba de correo · '.config('mail.from.name'));
                if ($from) {
                    $message->from($from, config('mail.from.name'));
                }
            });

            $this->info("Correo de prueba enviado a {$to}.");
            if ($mailer === 'log') {
                $this->line('Revísalo en storage/logs/laravel.log');
            } else {
                $this->line('Revisa la bandeja de entrada (y spam) de '.$to.'.');
            }

            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error('No se pudo enviar: '.$exception->getMessage());

            $message = mb_strtolower($exception->getMessage());
            if (str_contains($message, '535') || str_contains($message, 'authentication') || str_contains($message, 'invalid')) {
                $this->line('→ Credenciales incorrectas: revisa MAIL_USERNAME (email de acceso Brevo) y MAIL_PASSWORD (SMTP key generada en Brevo → SMTP & API).');
            } elseif (str_contains($message, '550') || str_contains($message, '553') || str_contains($message, 'sender')) {
                $this->line('→ El remitente no está verificado: añade y verifica la firma de remitente de '.$from.' en Brevo (Senders & IPs).');
            } elseif (str_contains($message, 'connection') || str_contains($message, 'timed out') || str_contains($message, 'resolve')) {
                $this->line('→ No hay conexión con el servidor SMTP: revisa MAIL_HOST (smtp-relay.brevo.com), MAIL_PORT (587) y MAIL_SCHEME (null).');
            }

            return self::FAILURE;
        }
    }
}
