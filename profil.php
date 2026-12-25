<?php
require __DIR__ . '/auth.php';
$titre = 'Mon profil';
$page_active = 'profil';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    if ($utilisateur['identifiant'] === 'demo.eleve') { flash('Compte de démonstration : modifications désactivées.', 'erreur'); header('Location: profil.php'); exit; }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'infos') {
            $email = trim($_POST['email'] ?? '');
            if ($email !== '' && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
                throw new RuntimeException('Adresse email invalide.');
            }
            $pdo->prepare('UPDATE utilisateurs SET email = ? WHERE id = ?')
                ->execute([$email !== '' ? $email : null, $utilisateur['id']]);
            flash('Profil mis à jour.');
        } elseif ($action === 'mot_de_passe') {
            $actuel = $_POST['actuel'] ?? '';
            $nouveau = $_POST['nouveau'] ?? '';
            $confirmation = $_POST['confirmation'] ?? '';

            if (!password_verify($actuel, $utilisateur['mot_de_passe'])) {
                throw new RuntimeException('Le mot de passe actuel est incorrect.');
            }
            if (strlen($nouveau) < 8) {
                throw new RuntimeException('Le nouveau mot de passe doit contenir au moins 8 caractères.');
            }
            if ($nouveau !== $confirmation) {
                throw new RuntimeException('Les deux nouveaux mots de passe ne correspondent pas.');
            }
            if ($nouveau === $actuel) {
                throw new RuntimeException('Le nouveau mot de passe doit être différent de l\'ancien.');
            }
            $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')
                ->execute([password_hash($nouveau, PASSWORD_DEFAULT), $utilisateur['id']]);
            session_regenerate_id(true);
            flash('Mot de passe modifié.');
        }
    } catch (PDOException $e) {
        flash('Erreur de base de données.', 'erreur');
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    header('Location: profil.php');
    exit;
}

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">👤 Mon profil</h1>
<p class="sous-titre">Tes informations et ta sécurité</p>
<?php afficher_flash(); ?>

<section class="grille">
    <div class="pile">
        <div class="panneau">
            <h2>Informations</h2>
            <dl class="fiche">
                <dt>Nom complet</dt><dd><?= htmlspecialchars($utilisateur['nom_complet'] !== '' ? $utilisateur['nom_complet'] : '—') ?></dd>
                <dt>Identifiant</dt><dd><?= htmlspecialchars($utilisateur['identifiant']) ?></dd>
                <dt>Rôle</dt><dd><?= libelle_role($utilisateur['role']) ?></dd>
                <dt>Classe</dt><dd><?= htmlspecialchars($utilisateur['classe_nom'] ?? '—') ?></dd>
            </dl>
        </div>
        <div class="panneau">
            <h2>Adresse email</h2>
            <form method="post" class="formulaire-grille">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="infos">
                <div class="champ pleine"><label>Email</label>
                    <input type="email" name="email" maxlength="100" value="<?= htmlspecialchars($utilisateur['email'] ?? '') ?>"></div>
                <button class="btn btn-principal">Enregistrer</button>
            </form>
        </div>
    </div>

    <div class="panneau">
        <h2>🔒 Changer le mot de passe</h2>
        <form method="post" class="formulaire-grille">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="mot_de_passe">
            <div class="champ pleine"><label>Mot de passe actuel</label><input type="password" name="actuel" required></div>
            <div class="champ pleine"><label>Nouveau mot de passe (8 caractères min.)</label><input type="password" name="nouveau" required></div>
            <div class="champ pleine"><label>Confirmer le nouveau mot de passe</label><input type="password" name="confirmation" required></div>
            <button class="btn btn-principal">Modifier</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/layout_bas.php'; ?>
