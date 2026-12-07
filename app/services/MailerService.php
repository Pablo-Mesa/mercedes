<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../../libs/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../libs/PHPMailer/src/SMTP.php';

class MailerService
{
    // Credenciales SMTP de Gmail (sin https://)
    private const SMTP_HOST  = 'smtp' . '.gmail.com';
    private const SMTP_PORT  = 587;
    private const SMTP_USER  = 'pablomesa1985@gmail.com';
    private const SMTP_PASS  = 'oqdl rupy yozs xfef'; // <-- Pega aquí tu App Password de 16 letras
    private const FROM_EMAIL = 'pablomesa1985@gmail.com';
    private const FROM_NAME  = 'SOLVER-APP';

    public static function send(string $to, string $subject, string $body): bool
    {
        $mail = new PHPMailer(true);

        try {
            // Configuración del servidor SMTP
            $mail->isSMTP();
            $mail->Host       = self::SMTP_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = self::SMTP_USER;
            $mail->Password   = str_replace(' ', '', self::SMTP_PASS);
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = self::SMTP_PORT;
            $mail->CharSet    = 'UTF-8';

            // Compatibilidad SSL/TLS para entorno local WAMP en Windows
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer'       => false,
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true,
                ],
            ];

            // Remitente y destinatario
            $mail->setFrom(self::FROM_EMAIL, self::FROM_NAME);
            $mail->addAddress($to);

            // Contenido
            $mail->isHTML(false);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            return $mail->send();
        } catch (Exception $e) {
            error_log('[MailerService SMTP Error] No se pudo enviar a ' . $to . ': ' . $mail->ErrorInfo);
            return false;
        }
    }
}
