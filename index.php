<?php
$config = require 'config.php';
$pdo = new PDO(
    "mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4",
    $config['user'],
    $config['pass']
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    if ($nom !== '' && strlen($nom) <= 50 && empty($_POST['modifier'])) {
        $stmt = $pdo->prepare('INSERT INTO eleves (nom) VALUES (?)');
        $stmt->execute([$nom]);
    }
    if ($nom !== '' && strlen($nom) <= 50 && !empty($_POST['modifier'])) {
        $stmt = $pdo->prepare('UPDATE eleves SET nom = ? WHERE id = ?');
        $stmt->execute([$nom, $_POST['modifier']]);
    }
    if (!empty($_POST['supprimer'])) {
        $stmt = $pdo->prepare('DELETE FROM eleves WHERE id = ?');
        $stmt->execute([$_POST['supprimer']]);
    }
    header('Location: /');
    exit;
}

function initiale($texte) {
    return function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($texte, 0, 1))
        : strtoupper(substr($texte, 0, 1));
}

$edition = $_GET['edit'] ?? null;
$q = trim($_GET['q'] ?? '');

if ($q !== '') {
    $stmt = $pdo->prepare('SELECT * FROM eleves WHERE nom LIKE ? ORDER BY nom');
    $stmt->execute(['%' . $q . '%']);
} else {
    $stmt = $pdo->query('SELECT * FROM eleves ORDER BY nom');
}
$eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = $pdo->query('SELECT COUNT(*) FROM eleves')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Gestion des élèves</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="carte">
    <header>
        <h1>🎓 Gestion des élèves</h1>
        <p>PHP + MariaDB, sous WSL</p>
        <span class="badge"><?= $total ?> élève(s)</span>
    </header>

    <form method="post" class="ligne-formulaire">
        <input type="text" name="nom" placeholder="Nom de l'élève" maxlength="50" required>
        <button type="submit" class="b-ajouter">Ajouter</button>
    </form>

    <form method="get" class="ligne-formulaire">
        <input type="search" name="q" placeholder="🔍 Rechercher..." value="<?= htmlspecialchars($q) ?>">
        <button type="submit" class="b-annuler">Chercher</button>
    </form>

    <?php if (empty($eleves)): ?>
        <p class="vide">Aucun élève trouvé.</p>
    <?php else: ?>
    <ul>
        <?php foreach ($eleves as $e): ?>
        <li>
            <div class="avatar"><?= htmlspecialchars(initiale($e['nom'])) ?></div>
            <?php if ($edition == $e['id']): ?>
                <form method="post" class="edition">
                    <input type="text" name="nom" value="<?= htmlspecialchars($e['nom']) ?>" maxlength="50" required>
                    <button name="modifier" value="<?= $e['id'] ?>" class="b-ajouter">OK</button>
                    <a href="/" class="bouton b-annuler">Annuler</a>
                </form>
            <?php else: ?>
                <span class="nom"><?= htmlspecialchars($e['nom']) ?></span>
                <div class="actions">
                    <a href="/?edit=<?= $e['id'] ?>" class="bouton b-modifier">Modifier</a>
                    <form method="post" onsubmit="return confirm('Supprimer cet élève ?')">
                        <button name="supprimer" value="<?= $e['id'] ?>" class="b-supprimer">Supprimer</button>
                    </form>
                </div>
            <?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <footer>Projet de Amadou Sall · 2026</footer>
</div>
</body>
</html>
