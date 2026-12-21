<?php
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/MailerService.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: lobby.php');
    exit;
}

$pdo = getDbConnection();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = "Jeton de sécurité invalide. Veuillez recharger la page.";
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'register') {
            $pseudo = trim($_POST['pseudo'] ?? '');
            $email  = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
            $pass   = $_POST['password'] ?? '';

            if (strlen($pseudo) < 3 || strlen($pseudo) > 30 || !preg_match('/^[a-zA-Z0-9_-]+$/', $pseudo)) {
                $error = "Le pseudo doit contenir entre 3 et 30 caractères.";
            } elseif (!$email) {
                $error = "Adresse mail invalide.";
            } elseif (strlen($pass) < 10) {
                $error = "Le mot de passe doit contenir au moins 10 caractères.";
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                try {
                    $stmt = $pdo->prepare("INSERT INTO utilisateurs (pseudo, email, mot_de_passe) VALUES (:pseudo, :email, :mdp)");
                    $stmt->execute(['pseudo' => $pseudo, 'email' => $email, 'mdp' => $hash]);
                    $message = "Compte créé avec succès ! Vous pouvez maintenant vous connecter.";
                } catch (PDOException $e) {
                    if ($e->getCode() === '23505') {
                        $error = "Ce pseudo ou cette adresse courriel est déjà utilisé.";
                    } else {
                        $error = "Erreur lors de l'inscription.";
                    }
                }
            }
        } elseif ($action === 'login') {
            if (!checkRateLimit('login', 5, 900)) {
                $error = "Trop de tentatives de connexion. Veuillez patienter 15 minutes.";
            } else {
                $login = trim($_POST['login'] ?? '');
                $pass  = $_POST['password'] ?? '';

                $stmt = $pdo->prepare("SELECT id, pseudo, mot_de_passe FROM utilisateurs WHERE email = :login OR pseudo = :login LIMIT 1");
                $stmt->execute(['login' => $login]);
                $user = $stmt->fetch();

                if ($user && password_verify($pass, $user['mot_de_passe'])) {
                    unset($_SESSION['rate_limit_login']);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['pseudo']  = $user['pseudo'];
                    header('Location: lobby.php');
                    exit;
                } else {
                    recordRateLimitAttempt('login');
                    $error = "Identifiants incorrects.";
                }
            }
        } elseif ($action === 'forgot') {
            if (!checkRateLimit('forgot', 3, 900)) {
                $error = "Trop de demandes de réinitialisation. Veuillez patienter 15 minutes.";
            } else {
                recordRateLimitAttempt('forgot');
                $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
                if ($email) {
                    $stmt = $pdo->prepare("SELECT id, pseudo, email FROM utilisateurs WHERE email = :email LIMIT 1");
                    $stmt->execute(['email' => $email]);
                    $user = $stmt->fetch();

                    if ($user) {
                        $pdo->prepare("UPDATE password_resets SET used = TRUE WHERE id_utilisateur = :uid")->execute(['uid' => $user['id']]);

                        $rawToken  = bin2hex(random_bytes(32));
                        $tokenHash = hash('sha256', $rawToken);

                        $ins = $pdo->prepare("
                            INSERT INTO password_resets (id_utilisateur, token_hash, expires_at)
                            VALUES (:uid, :hash, NOW() + INTERVAL '30 minutes')
                        ");
                        $ins->execute(['uid' => $user['id'], 'hash' => $tokenHash]);

                        $baseUrl = rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/');
                        $resetLink = "{$baseUrl}/reset.php?token={$rawToken}";

                        MailerService::sendResetEmail($user['email'], $user['pseudo'], $resetLink);
                    }
                }
                $message = "Si un compte correspond à cette adresse, un lien de réinitialisation vient d'être envoyé.";
            }
        }
    }
}
$csrf = getCsrfToken();
?>