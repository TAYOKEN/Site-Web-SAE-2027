<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailerService {
    private const RELAY_ENDPOINT = 'https://tfressin.fr/elearning/api/v1/send';

    public static function sendResetEmail(string $toEmail, string $pseudo, string $resetLink): bool {
        $env = getenv('APP_ENV') ?: 'local';
        error_log("[MAILER] Début envoi reset | APP_ENV={$env}");

        // MODE PRODUCTION : Relais officiel de l'enseignant (Render bloque SMTP)
        if ($env === 'production') {
            $apiKey = getenv('RELAY_API_KEY');
            if ($apiKey === false || $apiKey === '') {
                error_log('[MAILER][PROD] ERREUR : variable RELAY_API_KEY absente ou vide');
                return false;
            }

            // Vérification rapide du préfixe HTTPS
            if (!str_starts_with($resetLink, 'https://')) {
                error_log('[MAILER][PROD] ATTENTION : le lien ne commence pas par https:// (vérifier APP_URL sur Render)');
            }

            $payload = json_encode([
                'type' => 'password_reset',
                'to'   => $toEmail,
                'link' => $resetLink,
            ], JSON_UNESCAPED_SLASHES);

            if ($payload === false) {
                error_log('[MAILER][PROD] ERREUR : échec json_encode');
                return false;
            }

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

            $response  = curl_exec($ch);
            $curlErrno = curl_errno($ch);
            $curlError = curl_error($ch);
            $httpCode  = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);

            if ($response === false || $curlErrno !== 0) {
                error_log("[MAILER][PROD] ERREUR cURL ({$curlErrno}) : {$curlError}");
                return false;
            }

            if ($httpCode !== 202) {
                // On extrait uniquement le code d'erreur technique (ex: invalid_link, no_site_url)
                $decoded = json_decode($response, true);
                $apiError = is_array($decoded) && isset($decoded['error']) ? $decoded['error'] : 'non_specifie';
                error_log("[MAILER][PROD] REFUS Relais | HTTP={$httpCode} | error={$apiError}");
                return false;
            }

            error_log('[MAILER][PROD] SUCCES : Relais a accepté le mail (HTTP 202)');
            return true;
        }

        // MODE LOCAL : PHPMailer via SMTP
        error_log('[MAILER][LOCAL] Utilisation de PHPMailer SMTP');
        require_once __DIR__ . '/../vendor/autoload.php';
        $subject = "Boggle Online - Réinitialisation de votre mot de passe";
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

            $sent = $mail->send();
            error_log('[MAILER][LOCAL] Résultat envoi SMTP : ' . ($sent ? 'SUCCES' : 'ECHEC'));
            return $sent;
        } catch (Exception $e) {
            error_log("[MAILER][LOCAL] Erreur PHPMailer : " . $mail->ErrorInfo);
            return false;
        }
    }
}