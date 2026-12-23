<?php
session_start();
require __DIR__ . '/db.php';

if (!empty($_SESSION['utilisateur_id'])) {
    header('Location: /');
    exit;
}

$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM utilisateurs WHERE identifiant = ?');
    $stmt->execute([$identifiant]);
    $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($utilisateur && password_verify($mdp, $utilisateur['mot_de_passe'])) {
        session_regenerate_id(true);
        $_SESSION['utilisateur_id'] = $utilisateur['id'];
        $_SESSION['nom_utilisateur'] = $utilisateur['identifiant'];
        header('Location: /');
        exit;
    }
    $erreur = "Identifiant ou mot de passe incorrect.";
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="carte carte-etroite">
    <header>
        <h1>🔐 Connexion</h1>
        <p>Accède à la gestion des élèves</p>
    </header>

    <?php if (isset($_GET['cree'])): ?>
        <p class="message succes">Compte créé, tu peux te connecter.</p>
    <?php endif; ?>
    <?php if ($erreur): ?>
        <p class="message erreur"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form method="post" class="formulaire-colonne">
        <input type="text" name="identifiant" placeholder="Identifiant" maxlength="30" required
               value="<?= htmlspecialchars($_POST['identifiant'] ?? '') ?>">
        <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
        <button type="submit" class="b-ajouter">Se connecter</button>
    </form>

    <footer>Pas de compte ? <a href="inscription.php">S'inscrire</a></footer>
</div>
</body>
</html>
