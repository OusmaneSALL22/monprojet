<?php
require __DIR__ . '/auth.php';
exiger_role(['admin']);
$titre = 'Classes et matières';
$page_active = 'structure';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'ajouter_classe') {
            $nom = trim($_POST['nom'] ?? '');
            if ($nom === '' || strlen($nom) > 30) {
                throw new RuntimeException('Nom de classe invalide (1 à 30 caractères).');
            }
            $pdo->prepare('INSERT INTO classes (nom) VALUES (?)')->execute([$nom]);
            flash("Classe $nom créée.");
        } elseif ($action === 'supprimer_classe') {
            $id = (int) ($_POST['id'] ?? 0);
            $pdo->prepare('UPDATE utilisateurs SET classe_id = NULL WHERE classe_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM annonces WHERE classe_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM classes WHERE id = ?')->execute([$id]);
            flash('Classe supprimée. Ses élèves n\'ont plus de classe.');
        } elseif ($action === 'ajouter_matiere') {
            $nom = trim($_POST['nom'] ?? '');
            $coef = (int) ($_POST['coefficient'] ?? 1);
            if ($nom === '' || strlen($nom) > 50 || $coef < 1 || $coef > 10) {
                throw new RuntimeException('Matière invalide (nom de 1 à 50 caractères, coefficient de 1 à 10).');
            }
            $pdo->prepare('INSERT INTO matieres (nom, coefficient) VALUES (?, ?)')->execute([$nom, $coef]);
            flash("Matière $nom créée.");
        } elseif ($action === 'supprimer_matiere') {
            $pdo->prepare('DELETE FROM matieres WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('Matière supprimée, ainsi que ses notes et ses cours.');
        }
    } catch (PDOException $e) {
        flash($e->getCode() === '23000' ? 'Cet élément existe déjà.' : 'Erreur de base de données.', 'erreur');
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    header('Location: admin_structure.php');
    exit;
}

$classes = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM utilisateurs u WHERE u.classe_id = c.id) AS nb
     FROM classes c ORDER BY c.nom'
)->fetchAll(PDO::FETCH_ASSOC);
$matieres = $pdo->query('SELECT * FROM matieres ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">🏫 Classes et matières</h1>
<p class="sous-titre">Structure de l'école</p>
<?php afficher_flash(); ?>

<section class="grille">
    <div class="pile">
        <div class="panneau">
            <h2>Nouvelle classe</h2>
            <form method="post" class="formulaire-grille">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="ajouter_classe">
                <div class="champ"><label>Nom</label><input type="text" name="nom" maxlength="30" placeholder="ex. 3C" required></div>
                <button class="btn btn-principal">Ajouter</button>
            </form>
        </div>
        <div class="panneau">
            <h2>Classes (<?= count($classes) ?>)</h2>
            <?php if (!$classes): ?><p class="vide">Aucune classe.</p><?php endif; ?>
            <?php foreach ($classes as $c): ?>
                <div class="cours">
                    <span style="flex:1"><strong><?= htmlspecialchars($c['nom']) ?></strong>
                    <small><?= (int) $c['nb'] ?> compte(s)</small></span>
                    <form method="post" onsubmit="return confirm('Supprimer cette classe ?')">
                        <?= champ_csrf() ?>
                        <input type="hidden" name="action" value="supprimer_classe">
                        <input type="hidden" name="id" value="<?= $c['id'] ?>">
                        <button class="btn btn-danger btn-petit">Supprimer</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="pile">
        <div class="panneau">
            <h2>Nouvelle matière</h2>
            <form method="post" class="formulaire-grille">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="ajouter_matiere">
                <div class="champ"><label>Nom</label><input type="text" name="nom" maxlength="50" required></div>
                <div class="champ"><label>Coefficient</label><input type="number" name="coefficient" min="1" max="10" value="1" required></div>
                <button class="btn btn-principal">Ajouter</button>
            </form>
        </div>
        <div class="panneau">
            <h2>Matières (<?= count($matieres) ?>)</h2>
            <?php if (!$matieres): ?><p class="vide">Aucune matière.</p><?php endif; ?>
            <?php foreach ($matieres as $m): ?>
                <div class="cours">
                    <span style="flex:1"><strong><?= htmlspecialchars($m['nom']) ?></strong>
                    <small>Coefficient <?= (int) $m['coefficient'] ?></small></span>
                    <form method="post" onsubmit="return confirm('Supprimer cette matière et toutes ses notes ?')">
                        <?= champ_csrf() ?>
                        <input type="hidden" name="action" value="supprimer_matiere">
                        <input type="hidden" name="id" value="<?= $m['id'] ?>">
                        <button class="btn btn-danger btn-petit">Supprimer</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/layout_bas.php'; ?>
