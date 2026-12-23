<?php
session_start();
require __DIR__ . '/db.php';

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';
    $confirmation = $_POST['confirmation'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $identifiant)) {
        $erreur = "Identifiant : 3 à 30 caractères (lettres, chiffres, _).";
    } elseif (strlen($mdp) < 8) {
        $erreur = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($mdp !== $confirmation) {
        $erreur = "Les deux mots de passe ne correspondent pas.";
    } else {
        $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE identifiant = ?');
        $stmt->execute([$identifiant]);
        if ($stmt->fetch()) {
            $erreur = "Cet identifiant existe déjà.";
        } else {
            $stmt = $pdo->prepare('INSERT INTO utilisateurs (identifiant, mot_de_passe) VALUES (?, ?)');
            $stmt->execute([$identifiant, password_hash($mdp, PASSWORD_DEFAULT)]);
            header('Location: connexion.php?cree=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="carte carte-etroite">
    <header>
        <h1>📝 Inscription</h1>
        <p>Crée ton compte</p>
    </header>

    <?php if ($erreur): ?>
        <p class="message erreur"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form method="post" class="formulaire-colonne">
        <input type="text" name="identifiant" placeholder="Identifiant" maxlength="30" required
               value="<?= htmlspecialchars($_POST['identifiant'] ?? '') ?>">
        <input type="password" name="mot_de_passe" placeholder="Mot de passe (8 caractères min.)" required>
        <input type="password" name="confirmation" placeholder="Confirme le mot de passe" required>
        <button type="submit" class="b-ajouter">Créer mon compte</button>
    </form>

    <footer>Déjà un compte ? <a href="connexion.php">Se connecter</a></footer>
</div>
</body>
</html>
