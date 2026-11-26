<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;

/** Envío por SMTP con las variables MAIL_* del .env (igual que la clase Mail anterior). */
final class Correo
{
    public static function enviar(string $para, string $cuerpo, string $asunto): array
    {
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $_ENV['MAIL_HOST'];
            $mail->SMTPAuth = true;
            $mail->Username = $_ENV['MAIL_USERNAME'];
            $mail->Password = $_ENV['MAIL_PASS'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = (int) $_ENV['MAIL_PORT'];
            $mail->setFrom($_ENV['MAIL_FROM'], 'Receta Facil');
            $mail->addAddress($para);
            $mail->isHTML(true);
            $mail->Subject = $asunto;
            $mail->Body = $cuerpo;
            if ($mail->send()) {
                return ['Message' => 'Correo enviado correctamente', 'Code' => '200'];
            }

            return ['Message' => 'Error al enviar el correo: ' . $mail->ErrorInfo, 'Code' => '500'];
        } catch (\Throwable $e) {
            return ['Message' => $e->getMessage(), 'Code' => '500'];
        }
    }
}
