<?php
require __DIR__ . '/auth.php';
exiger_role(['admin']);
$titre = 'Comptes et élèves';
$page_active = 'admin_eleves';

function classe_valide(PDO $pdo, $id) {
    if (!$id) return null;
    $s = $pdo->prepare('SELECT id FROM classes WHERE id = ?');
    $s->execute([$id]);
    if (!$s->fetch()) throw new RuntimeException('Classe inconnue.');
    return $id;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'creer') {
            $identifiant = trim($_POST['identifiant'] ?? '');
            $nom_complet = trim($_POST['nom_complet'] ?? '');
            $mdp = $_POST['mot_de_passe'] ?? '';
            $role = in_array($_POST['role'] ?? '', ['eleve', 'enseignant'], true) ? $_POST['role'] : 'eleve';
            $classe_id = classe_valide($pdo, (int) ($_POST['classe_id'] ?? 0));

            if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $identifiant)) {
                throw new RuntimeException('Identifiant : 3 à 30 caractères (lettres, chiffres, _ ou .).');
            }
            if ($nom_complet === '' || strlen($nom_complet) > 80) {
                throw new RuntimeException('Nom complet obligatoire (80 caractères maximum).');
            }
            if (strlen($mdp) < 8) {
                throw new RuntimeException('Le mot de passe doit contenir au moins 8 caractères.');
            }
            $pdo->prepare('INSERT INTO utilisateurs (identifiant, mot_de_passe, role, nom_complet, classe_id) VALUES (?, ?, ?, ?, ?)')
                ->execute([$identifiant, password_hash($mdp, PASSWORD_DEFAULT), $role, $nom_complet, $classe_id]);
            flash("Compte $identifiant créé.");
        } elseif ($action === 'affecter') {
            $classe_id = classe_valide($pdo, (int) ($_POST['classe_id'] ?? 0));
            $pdo->prepare('UPDATE utilisateurs SET classe_id = ? WHERE id = ?')
                ->execute([$classe_id, (int) ($_POST['id'] ?? 0)]);
            flash('Classe mise à jour.');
        } elseif ($action === 'supprimer') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id === (int) $utilisateur['id']) {
                throw new RuntimeException('Tu ne peux pas supprimer ton propre compte.');
            }
            $pdo->prepare("DELETE FROM utilisateurs WHERE id = ? AND role <> 'admin'")->execute([$id]);
            flash('Compte supprimé, avec ses notes et ses absences.');
        }
    } catch (PDOException $e) {
        flash($e->getCode() === '23000' ? 'Cet identifiant existe déjà.' : 'Erreur de base de données.', 'erreur');
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    header('Location: admin_eleves.php');
    exit;
}

$classes = $pdo->query('SELECT * FROM classes ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
$filtre = (int) ($_GET['c'] ?? 0);

$sql = 'SELECT u.*, c.nom AS classe_nom FROM utilisateurs u LEFT JOIN classes c ON c.id = u.classe_id';
$params = [];
if ($filtre > 0) {
    $sql .= ' WHERE u.classe_id = ?';
    $params[] = $filtre;
}
$sql .= ' ORDER BY u.role, u.nom_complet, u.identifiant';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$comptes = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">👥 Comptes et élèves</h1>
<p class="sous-titre">Créer des comptes et les affecter aux classes</p>
<?php afficher_flash(); ?>

<div class="pile">
    <div class="panneau">
        <h2>Nouveau compte</h2>
        <form method="post" class="formulaire-grille">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="creer">
            <div class="champ"><label>Identifiant</label><input type="text" name="identifiant" maxlength="30" required></div>
            <div class="champ"><label>Nom complet</label><input type="text" name="nom_complet" maxlength="80" required></div>
            <div class="champ"><label>Mot de passe (8 min.)</label><input type="password" name="mot_de_passe" required></div>
            <div class="champ"><label>Rôle</label>
                <select name="role"><option value="eleve">Élève</option><option value="enseignant">Enseignant</option></select></div>
            <div class="champ"><label>Classe</label>
                <select name="classe_id"><option value="0">Aucune</option>
                <?php foreach ($classes as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></option>
                <?php endforeach; ?></select></div>
            <button class="btn btn-principal">Créer le compte</button>
        </form>
    </div>

    <div class="filtres">
        <a href="admin_eleves.php" class="<?= $filtre === 0 ? 'actif' : '' ?>">Tous</a>
        <?php foreach ($classes as $c): ?>
            <a href="admin_eleves.php?c=<?= $c['id'] ?>" class="<?= $filtre === (int) $c['id'] ? 'actif' : '' ?>"><?= htmlspecialchars($c['nom']) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="panneau tableau-defile">
        <h2>Comptes (<?= count($comptes) ?>)</h2>
        <table class="bulletin">
            <thead><tr><th>Nom</th><th>Identifiant</th><th>Rôle</th><th>Classe</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($comptes as $u): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($u['nom_complet'] !== '' ? $u['nom_complet'] : '—') ?></strong></td>
                    <td><?= htmlspecialchars($u['identifiant']) ?></td>
                    <td><span class="badge-role"><?= libelle_role($u['role']) ?></span></td>
                    <td>
                        <form method="post" class="ligne-actions">
                            <?= champ_csrf() ?>
                            <input type="hidden" name="action" value="affecter">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <select name="classe_id">
                                <option value="0">Aucune</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= (int) $u['classe_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="btn btn-ok btn-petit">OK</button>
                        </form>
                    </td>
                    <td>
                        <?php if ($u['role'] !== 'admin'): ?>
                        <form method="post" onsubmit="return confirm('Supprimer ce compte ?')">
                            <?= champ_csrf() ?>
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <button class="btn btn-danger btn-petit">Supprimer</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/layout_bas.php'; ?>
