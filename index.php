<?php
$pdo = new PDO('mysql:host=localhost;dbname=monprojet', 'amadou', 'amadou');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['nom'])) {
        $stmt = $pdo->prepare('INSERT INTO eleves (nom) VALUES (?)');
        $stmt->execute([$_POST['nom']]);
    }
    if (!empty($_POST['supprimer'])) {
        $stmt = $pdo->prepare('DELETE FROM eleves WHERE id = ?');
        $stmt->execute([$_POST['supprimer']]);
    }
    header('Location: /');
    exit;
}
?>
<form method="post">
    <input type="text" name="nom" placeholder="Nom de l'élève" required>
    <button type="submit">Ajouter</button>
</form>
<ul>
<?php foreach ($pdo->query('SELECT * FROM eleves') as $ligne): ?>
    <li>
        <?= htmlspecialchars($ligne['nom']) ?>
        <form method="post" style="display:inline">
            <button name="supprimer" value="<?= $ligne['id'] ?>">Supprimer</button>
        </form>
    </li>
<?php endforeach; ?>
</ul>
