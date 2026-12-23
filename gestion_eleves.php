<?php
require __DIR__ . "/auth.php";
exiger_role(["admin"]);
$config = require 'config.php';
$pdo = new PDO(
    "mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4",
    $config['user'],
    $config['pass']
);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function lire_note($valeur) {
    $valeur = str_replace(',', '.', trim($valeur ?? ''));
    if ($valeur === '' || !is_numeric($valeur)) {
        return null;
    }
    $n = (float) $valeur;
    return ($n >= 0 && $n <= 20) ? $n : null;
}

function initiale($texte) {
    return function_exists('mb_substr')
        ? mb_strtoupper(mb_substr($texte, 0, 1))
        : strtoupper(substr($texte, 0, 1));
}

function classe_note($note) {
    if ($note === null) return '';
    return $note >= 10 ? 'note-ok' : 'note-bas';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $classe = trim($_POST['classe'] ?? '');
    $note = lire_note($_POST['note'] ?? '');

    if ($nom !== '' && strlen($nom) <= 50 && strlen($classe) <= 30) {
        if (empty($_POST['modifier'])) {
            $stmt = $pdo->prepare('INSERT INTO eleves (nom, classe, note) VALUES (?, ?, ?)');
            $stmt->execute([$nom, $classe, $note]);
        } else {
            $stmt = $pdo->prepare('UPDATE eleves SET nom = ?, classe = ?, note = ? WHERE id = ?');
            $stmt->execute([$nom, $classe, $note, $_POST['modifier']]);
        }
    }
    if (!empty($_POST['supprimer'])) {
        $stmt = $pdo->prepare('DELETE FROM eleves WHERE id = ?');
        $stmt->execute([$_POST['supprimer']]);
    }
    header('Location: gestion_eleves.php');
    exit;
}

$edition = $_GET['edit'] ?? null;
$q = trim($_GET['q'] ?? '');

if ($q !== '') {
    $stmt = $pdo->prepare('SELECT * FROM eleves WHERE nom LIKE ? OR classe LIKE ? ORDER BY nom');
    $stmt->execute(['%' . $q . '%', '%' . $q . '%']);
} else {
    $stmt = $pdo->query('SELECT * FROM eleves ORDER BY nom');
}
$eleves = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = $pdo->query('SELECT COUNT(*) FROM eleves')->fetchColumn();
$moyenne = $pdo->query('SELECT AVG(note) FROM eleves')->fetchColumn();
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
    <div class="barre-user">👤 <?= htmlspecialchars($_SESSION["nom_utilisateur"]) ?> · <a href="deconnexion.php">Déconnexion</a></div>
    <header>
        <h1>🎓 Gestion des élèves</h1>
        <p>PHP + MariaDB, sous WSL</p>
        <span class="badge"><?= $total ?> élève(s)</span>
        <?php if ($moyenne !== null): ?>
            <span class="badge">Moyenne : <?= number_format((float) $moyenne, 2, ',', '') ?>/20</span>
        <?php endif; ?>
    </header>

    <form method="post" class="ligne-formulaire">
        <input type="text" name="nom" placeholder="Nom" maxlength="50" required>
        <input type="text" name="classe" placeholder="Classe" maxlength="30" class="petit">
        <input type="number" name="note" placeholder="Note" min="0" max="20" step="0.01" class="petit">
        <button type="submit" class="b-ajouter">Ajouter</button>
    </form>

    <form method="get" class="ligne-formulaire">
        <input type="search" name="q" placeholder="🔍 Nom ou classe..." value="<?= htmlspecialchars($q) ?>">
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
                    <input type="text" name="classe" value="<?= htmlspecialchars($e['classe'] ?? '') ?>" maxlength="30" class="petit" placeholder="Classe">
                    <input type="number" name="note" value="<?= htmlspecialchars((string) ($e['note'] ?? '')) ?>" min="0" max="20" step="0.01" class="petit" placeholder="Note">
                    <button name="modifier" value="<?= $e['id'] ?>" class="b-ajouter">OK</button>
                    <a href="gestion_eleves.php" class="bouton b-annuler">Annuler</a>
                </form>
            <?php else: ?>
                <div class="infos">
                    <span class="nom"><?= htmlspecialchars($e['nom']) ?></span>
                    <?php if (!empty($e['classe'])): ?>
                        <span class="classe"><?= htmlspecialchars($e['classe']) ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($e['note'] !== null): ?>
                    <span class="note <?= classe_note((float) $e['note']) ?>">
                        <?= number_format((float) $e['note'], 2, ',', '') ?>
                    </span>
                <?php endif; ?>
                <div class="actions">
                    <a href="gestion_eleves.php?edit=<?= $e['id'] ?>" class="bouton b-modifier">Modifier</a>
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
