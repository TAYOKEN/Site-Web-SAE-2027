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
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion & Inscription</title>
    <style>
  :root {
    --bg: #0f172a;
    --card: #1e293b;
    --tile: #f8fafc;
    --accent: #f59e0b;
    --text: #f1f5f9;
}

body {
    font-family: system-ui, sans-serif;
    background: var(--bg);
    color: var(--text);
    margin: 0;
    padding: 2rem;
    display: flex;
    flex-direction: column;
    align-items: center;
}

.boggle-logo {
    display: flex;
    gap: 8px;
    margin-bottom: 1rem;
}

.tile {
    width: 52px;
    height: 52px;
    background: var(--tile);
    color: #0f172a;
    font-weight: 900;
    font-size: 1.8rem;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    box-shadow: 0 4px 0 #94a3b8;
    transform: rotate(-2deg);
}

.tile:nth-child(even) {
    transform: rotate(2deg);
    background: var(--accent);
}

.subtitle {
    color: #94a3b8;
    margin-bottom: 2rem;
    text-align: center;
}

.grid-auth {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    width: 100%;
    max-width: 1020px;
}

.card {
    background: var(--card);
    padding: 1.5rem;
    border-radius: 12px;
    border: 1px solid #334155;
}

h2 {
    margin-top: 0;
    color: var(--accent);
    font-size: 1.25rem;
}

label {
    display: block;
    margin-top: 0.8rem;
    font-size: 0.9rem;
    color: #cbd5e1;
}

input {
    width: 100%;
    box-sizing: border-box;
    padding: 0.65rem;
    margin-top: 0.3rem;
    border-radius: 6px;
    border: 1px solid #475569;
    background: #0f172a;
    color: white;
}

button {
    width: 100%;
    margin-top: 1.2rem;
    padding: 0.75rem;
    background: var(--accent);
    color: #0f172a;
    font-weight: bold;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

button:hover {
    filter: brightness(1.1);
}

.alert {
    max-width: 1020px;
    width: 100%;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
    box-sizing: border-box;
}

.alert-err {
    background: #7f1d1d;
    border: 1px solid #ef4444;
}

.alert-ok {
    background: #14532d;
    border: 1px solid #22c55e;
}
    </style>
</head>
<body>

    <div class="boggle-logo" aria-label="BOGGLE">
        <div class="tile">B</div><div class="tile">O</div><div class="tile">G</div>
        <div class="tile">G</div><div class="tile">L</div><div class="tile">E</div>
    </div>
    <p class="subtitle">Jouez au jeu iconique en ligne !</p>

    <?php if ($error): ?><div class="alert alert-err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($message): ?><div class="alert alert-ok"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if (($_GET['error'] ?? '') === 'auth_required'): ?>
        <div class="alert alert-err">Veuillez vous connecter pour accéder au salon des parties.</div>
    <?php endif; ?>

    <div class="grid-auth">
        <section class="card">
            <h2>Se connecter</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="action" value="login">
                <label>Pseudo ou Courriel</label>
                <input type="text" name="login" required autocomplete="username">
                <label>Mot de passe</label>
                <input type="password" name="password" required autocomplete="current-password">
                <button type="submit">Entrer dans le salon</button>
            </form>
        </section>

        <section class="card">
            <h2>Créer un compte</h2>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="action" value="register">
                <label>Pseudo (3-30 caractères)</label>
                <input type="text" name="pseudo" required minlength="3" maxlength="30">
                <label>Adresse courriel</label>
                <input type="email" name="email" required placeholder="prenom.nom@edu.univ-eiffel.fr">
                <label>Mot de passe (10 caractères min.)</label>
                <input type="password" name="password" required minlength="10" autocomplete="new-password">
                <button type="submit">S'inscrire</button>
            </form>
        </section>

        <section class="card">
            <h2>Mot de passe oublié ?</h2>
            <p style="font-size:0.85rem; color:#94a3b8;">Entrez votre adresse mail de l'université pour recevoir un lien de réinitialisation à usage unique.</p>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                <input type="hidden" name="action" value="forgot">
                <label>Adresse mail</label>
                <input type="email" name="email" required>
                <button type="submit">Envoyer le lien</button>
            </form>
        </section>
    </div>

</body>
</html>