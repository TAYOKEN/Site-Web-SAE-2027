<?php
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();
$rawToken = $_GET['token'] ?? $_POST['token'] ?? '';
$tokenHash = hash('sha256', $rawToken);
$error = '';
$success = '';

$stmt = $pdo->prepare("
    SELECT pr.id AS reset_id, pr.id_utilisateur, u.pseudo
    FROM password_resets pr
    JOIN utilisateurs u ON u.id = pr.id_utilisateur
    WHERE pr.token_hash = :hash AND pr.used = FALSE AND pr.expires_at > NOW()
    LIMIT 1
");
$stmt->execute(['hash' => $tokenHash]);
$resetRequest = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetRequest) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = "Jeton CSRF invalide.";
    } else {
        $newPass = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';

        if (strlen($newPass) < 10) {
            $error = "Le nouveau mot de passe doit contenir au moins 10 caractères.";
        } elseif ($newPass !== $confirm) {
            $error = "Les mots de passe ne correspondent pas.";
        } else {
            $pdo->beginTransaction();
            try {
                $newHash = password_hash($newPass, PASSWORD_DEFAULT);
                $updUser = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :mdp WHERE id = :uid");
                $updUser->execute(['mdp' => $newHash, 'uid' => $resetRequest['id_utilisateur']]);

                $updToken = $pdo->prepare("UPDATE password_resets SET used = TRUE WHERE id = :rid");
                $updToken->execute(['rid' => $resetRequest['reset_id']]);

                $pdo->commit();
                $success = "Votre mot de passe a été modifié. Ce lien est désormais désactivé.";
                $resetRequest = null;
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Erreur technique lors de la mise à jour.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouveau mot de passe</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #f1f5f9; display: flex; justify-content: center; padding: 3rem; }
        .card { background: #1e293b; padding: 2rem; border-radius: 12px; max-width: 420px; width: 100%; border: 1px solid #334155; }
        input { width: 100%; box-sizing: border-box; padding: 0.65rem; margin: 0.4rem 0 1rem; border-radius: 6px; border: 1px solid #475569; background: #0f172a; color: white; }
        button, a.btn { display: block; text-align: center; text-decoration: none; width: 100%; box-sizing: border-box; padding: 0.75rem; background: #f59e0b; color: #0f172a; font-weight: bold; border: none; border-radius: 6px; cursor: pointer; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Réinitialisation du mot de passe</h2>
        <?php if ($error): ?><p style="color:#f87171;"><?= htmlspecialchars($error) ?></p><?php endif; ?>
        <?php if ($success): ?>
            <p style="color:#4ade80;"><?= htmlspecialchars($success) ?></p>
            <a class="btn" href="index.php">Retour à la connexion</a>
        <?php elseif (!$resetRequest): ?>
            <p style="color:#f87171;">Ce lien de réinitialisation est invalide, expiré ou a déjà été utilisé.</p>
            <a class="btn" href="index.php">Retour à l'accueil</a>
        <?php else: ?>
            <p>Joueur : <strong><?= htmlspecialchars($resetRequest['pseudo']) ?></strong></p>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= getCsrfToken() ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($rawToken) ?>">
                <label>Nouveau mot de passe (10 caractères min.)</label>
                <input type="password" name="password" required minlength="10">
                <label>Confirmer le mot de passe</label>
                <input type="password" name="password_confirm" required minlength="10">
                <button type="submit">Valider le nouveau mot de passe</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
