<?php
session_start();
require __DIR__ . '/db.php';

if (!empty($_SESSION['utilisateur_id'])) {
    header('Location: /');
    exit;
}

const MAX_PAR_COMPTE = 5;
const MAX_PAR_IP = 20;
const FENETRE_MINUTES = 15;

$ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';
    $cle = strtolower(substr($identifiant, 0, 30));

    $pdo->exec('DELETE FROM tentatives_connexion WHERE date_tentative < NOW() - INTERVAL 1 DAY');

    $fenetre = 'date_tentative > NOW() - INTERVAL ' . FENETRE_MINUTES . ' MINUTE';
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tentatives_connexion WHERE identifiant = ? AND ip = ? AND $fenetre");
    $stmt->execute([$cle, $ip]);
    $par_compte = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tentatives_connexion WHERE ip = ? AND $fenetre");
    $stmt->execute([$ip]);
    $par_ip = (int) $stmt->fetchColumn();

    if ($par_compte >= MAX_PAR_COMPTE || $par_ip >= MAX_PAR_IP) {
        $erreur = 'Trop de tentatives échouées. Réessaie dans ' . FENETRE_MINUTES . ' minutes.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM utilisateurs WHERE identifiant = ?');
        $stmt->execute([$identifiant]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($utilisateur && password_verify($mdp, $utilisateur['mot_de_passe'])) {
            $pdo->prepare('DELETE FROM tentatives_connexion WHERE identifiant = ? AND ip = ?')->execute([$cle, $ip]);
            session_regenerate_id(true);
            $_SESSION['utilisateur_id'] = $utilisateur['id'];
            $_SESSION['nom_utilisateur'] = $utilisateur['identifiant'];
            header('Location: /');
            exit;
        }

        $pdo->prepare('INSERT INTO tentatives_connexion (identifiant, ip) VALUES (?, ?)')->execute([$cle, $ip]);
        $erreur = 'Identifiant ou mot de passe incorrect.';
    }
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
        <p>Accède à ton portail scolaire</p>
    </header>

    <?php if ($erreur): ?>
        <p class="message erreur"><?= htmlspecialchars($erreur) ?></p>
    <?php endif; ?>

    <form method="post" class="formulaire-colonne">
        <input type="text" name="identifiant" placeholder="Identifiant" maxlength="30" required
               value="<?= htmlspecialchars($_POST['identifiant'] ?? '') ?>">
        <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
        <button type="submit" class="b-ajouter">Se connecter</button>
    </form>

    <footer>Les comptes sont fournis par l’administration.</footer>
</div>
</body>
</html>
