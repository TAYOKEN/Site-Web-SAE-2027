<?php
require_once __DIR__ . '/../config/security.php';
requireAuth();

$partiesFictives = [
    ['id' => 104, 'hote' => 'yanis',   'langue' => 'FR (4x4)', 'joueurs' => '2 / 4', 'statut' => 'En attente'],
    ['id' => 103, 'hote' => 'thomas', 'langue' => 'FR (4x4)', 'joueurs' => '3 / 4', 'statut' => 'En cours'],
    ['id' => 102, 'hote' => 'louis',  'langue' => 'EN (5x5)', 'joueurs' => '4 / 4', 'statut' => 'Terminée'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Salon</title>
    <style>
       body {
    font-family: system-ui, sans-serif;
    background: #0f172a;
    color: #f1f5f9;
    margin: 0;
    padding: 2rem;
}

.container {
    max-width: 900px;
    margin: auto;
}

header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid #334155;
    padding-bottom: 1rem;
    margin-bottom: 2rem;
}

.btn-new {
    background: #22c55e;
    color: #052e16;
    padding: 0.75rem 1.25rem;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
}

.btn-logout {
    background: #334155;
    color: #f1f5f9;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    text-decoration: none;
    font-size: 0.9rem;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: #1e293b;
    border-radius: 10px;
    overflow: hidden;
}

th, td {
    padding: 1rem;
    text-align: left;
    border-bottom: 1px solid #334155;
}

th {
    background: #0f172a;
    color: #f59e0b;
}
    </style>
</head>
<body>
    <div class="container">
        <header>
            <div>
                <h1 style="margin:0; color:#f59e0b;">BOGGLE</h1>
                <small>Connecté en tant que <strong><?= htmlspecialchars($_SESSION['pseudo']) ?></strong></small>
            </div>
                    <div style="display:flex; gap:1rem; align-items:center;">
                        <a href="partie.php" class="btn-new">Nouvelle partie</a>
                         <form method="POST" action="logout.php" style="margin:0;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(getCsrfToken()) ?>">
                         <button type="submit" class="btn-logout" style="border:none; cursor:pointer; font-family:inherit;">Déconnexion</button>
                     </form>
            </div>
        </header>

        <h2>Parties disponibles</h2>
        <table>
            <thead>
                <tr>
                    <th># Partie</th>
                    <th>Hôte</th>
                    <th>Format</th>
                    <th>Joueurs</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($partiesFictives as $p): ?>
                <tr>
                    <td>#<?= $p['id'] ?></td>
                    <td><?= htmlspecialchars($p['hote']) ?></td>
                    <td><?= htmlspecialchars($p['langue']) ?></td>
                    <td><?= htmlspecialchars($p['joueurs']) ?></td>
                    <td><?= htmlspecialchars($p['statut']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
