<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailerService {
    private const RELAY_ENDPOINT = 'https://tfressin.fr/elearning/api/v1/send';

    public static function sendResetEmail(string $toEmail, string $pseudo, string $resetLink): bool {
        $env = getenv('APP_ENV') ?: 'local';

        // MODE PRODUCTION
        if ($env === 'production') {
            $apiKey = getenv('RELAY_API_KEY');
            if ($apiKey === false || $apiKey === '') {
                error_log('Relais : variable RELAY_API_KEY absente');
                return false;
            }

            
            $payload = json_encode([
                'type' => 'password_reset',
                'to'   => $toEmail,
                'link' => $resetLink,
            ], JSON_UNESCAPED_SLASHES);

            $ch = curl_init(self::RELAY_ENDPOINT);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . $apiKey,
                    'Content-Type: application/json',
                ],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
            ]);

            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);

            // log des codes html
            if ($response === false || $httpCode !== 202) {
                error_log('Relais : code ' . $httpCode);
                return false;
            }

            return true;
        }

        // MODE LOCAL
        require_once __DIR__ . '/../vendor/autoload.php';
        $subject = "Réinitialisation de votre mot de passe";
        $safePseudo = htmlspecialchars($pseudo, ENT_QUOTES, 'UTF-8');
        $safeLink = htmlspecialchars($resetLink, ENT_QUOTES, 'UTF-8');

        $htmlBody = "
            <h2>Bonjour {$safePseudo},</h2>
            <p>Vous avez demandé la réinitialisation de votre mot de passe sur <strong>Boggle Online</strong>.</p>
            <p><a href='{$safeLink}'>Cliquez ici pour choisir un nouveau mot de passe</a></p>
            <p><small>Ce lien est valable 30 minutes et ne peut être utilisé qu'une seule fois.</small></p>
        ";

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = getenv('SMTP_HOST') ?: 'partage.univ-eiffel.fr';
            $mail->SMTPAuth   = true;
            $mail->Username   = getenv('SMTP_USER');
            $mail->Password   = getenv('SMTP_PASS');

            $port = (int)(getenv('SMTP_PORT') ?: 465);
            $mail->Port       = $port;
            $mail->SMTPSecure = ($port === 465)
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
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