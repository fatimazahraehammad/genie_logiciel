<?php

namespace App\Services;

use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Log;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

class MailService
{
    public function envoyer(string $destinataire, string $sujet, string $vue, array $donnees = [], array $pieces = []): bool
    {
        if (app()->runningUnitTests()) {
            return false;
        }
        set_time_limit(180);
        try {
            $config = config('services.phpmailer');
            $markdown = app(Markdown::class);

            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $config['host'];
            $mail->Port       = (int) $config['port'];
            $mail->SMTPAuth   = true;
            $mail->Username   = (string) $config['username'];
            $mail->Password   = (string) $config['password'];
            $mail->SMTPSecure = $config['encryption'];
            $mail->Timeout    = 60;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($config['from_address'], $config['from_name']);
            $mail->addAddress($destinataire);

            $mail->isHTML(true);
            $mail->Subject = $sujet;
            $mail->Body    = (string) $markdown->render($vue, $donnees);
            $mail->AltBody = (string) $markdown->renderText($vue, $donnees);

            foreach ($pieces as $piece) {
                $mail->addStringAttachment($piece['contenu'](), $piece['nom'], 'base64', 'application/pdf');
            }

            $mail->send();

            return true;
        } catch (Throwable $e) {
            Log::error('Email non envoyé à ' . $destinataire . ' (' . $sujet . ') : ' . $e->getMessage());

            return false;
        }
    }
}