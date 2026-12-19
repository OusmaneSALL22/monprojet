<?php
<?php
$config = require 'config.php';
$pdo = new PDO(
    "mysql:host={$config['host']};dbname={$config['dbname']};charset=utf8mb4",
    $config['user'],
    $config['pass']
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['nom']) && empty($_POST['modifier'])) {
        $stmt = $pdo->prepare('INSERT INTO eleves (nom) VALUES (?)');
        $stmt->execute([$_POST['nom']]);
    }
    if (!empty($_POST['modifier']) && !empty($_POST['nom'])) {
        $stmt = $pdo->prepare('UPDATE eleves SET nom = ? WHERE id = ?');
        $stmt->execute([$_POST['nom'], $_POST['modifier']]);
    }
    if (!empty($_POST['supprimer'])) {
        $stmt = $pdo->prepare('DELETE FROM eleves WHERE id = ?');
        $stmt->execute([$_POST['supprimer']]);
    }
    header('Location: /');
    exit;
}

$edition = $_GET['edit'] ?? null;
?>
<form method="post">
    <input type="text" name="nom" placeholder="Nom de l'élève" required>
    <button type="submit">Ajouter</button>
</form>
<ul>
<?php foreach ($pdo->query('SELECT * FROM eleves') as $ligne): ?>
    <li>
    <?php if ($edition == $ligne['id']): ?>
        <form method="post" style="display:inline">
            <input type="text" name="nom" value="<?= htmlspecialchars($ligne['nom']) ?>" required>
            <button name="modifier" value="<?= $ligne['id'] ?>">Enregistrer</button>
            <a href="/">Annuler</a>
        </form>
    <?php else: ?>
        <?= htmlspecialchars($ligne['nom']) ?>
        <a href="/?edit=<?= $ligne['id'] ?>">Modifier</a>
        <form method="post" style="display:inline">
            <button name="supprimer" value="<?= $ligne['id'] ?>">Supprimer</button>
        </form>
    <?php endif; ?>
    </li>
<?php endforeach; ?>
</ul>
