<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailerService {
    public static function sendResetEmail(string $toEmail, string $pseudo, string $resetLink): bool {
        $env = getenv('APP_ENV') ?: 'local';
        $subject = "Boggle Online - Reinitialisation de votre mot de passe";
        $htmlBody = "
            <h2>Bonjour " . htmlspecialchars($pseudo, ENT_QUOTES, 'UTF-8') . ",</h2>
            <p>Vous avez demandé la réinitialisation de votre mot de passe sur <strong>Boggle Online</strong>.</p>
            <p><a href='{$resetLink}'>Cliquez ici pour choisir un nouveau mot de passe</a></p>
            <p><small>Ce lien est valable 30 minutes et ne peut être utilisé qu'une seule fois.</small></p>
        ";

        // MODE PRODUCTION : API Relais de l'enseignant (Render bloque SMTP)
        if ($env === 'production') {
            $apiUrl = getenv('MAIL_API_URL');
            $apiKey = getenv('MAIL_API_KEY');

            $payload = json_encode([
                'to'      => $toEmail,
                'subject' => $subject,
                'html'    => $htmlBody
            ]);

            $ch = curl_init($apiUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $apiKey
                ],
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_TIMEOUT        => 10
            ]);

            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $httpCode >= 200 && $httpCode < 300;
        }

        // MODE LOCAL : PHPMailer via SMTP
        require_once __DIR__ . '/../vendor/autoload.php';
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = getenv('SMTP_HOST') ?: 'smtp.univ-eiffel.fr';
            $mail->SMTPAuth   = true;
            $mail->Username   = getenv('SMTP_USER');
            $mail->Password   = getenv('SMTP_PASS');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = (int)(getenv('SMTP_PORT') ?: 587);
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(getenv('SMTP_FROM') ?: getenv('SMTP_USER'), 'Boggle Online');
            $mail->addAddress($toEmail, $pseudo);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;

            return $mail->send();
        } catch (Exception $e) {
            error_log("Erreur PHPMailer : " . $mail->ErrorInfo);
            return false;
        }
    }
}
