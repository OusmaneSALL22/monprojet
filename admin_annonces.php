<?php
require __DIR__ . '/auth.php';
exiger_role(['admin', 'enseignant']);
$titre = 'Publier une annonce';
$page_active = 'admin_annonces';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'publier') {
            $titre_a = trim($_POST['titre'] ?? '');
            $contenu = trim($_POST['contenu'] ?? '');
            $classe_id = (int) ($_POST['classe_id'] ?? 0) ?: null;

            if ($titre_a === '' || strlen($titre_a) > 100) throw new RuntimeException('Titre obligatoire (100 caractères maximum).');
            if ($contenu === '' || strlen($contenu) > 2000) throw new RuntimeException('Message obligatoire (2000 caractères maximum).');
            if ($classe_id) {
                $s = $pdo->prepare('SELECT id FROM classes WHERE id = ?');
                $s->execute([$classe_id]);
                if (!$s->fetch()) throw new RuntimeException('Classe inconnue.');
            }
            $pdo->prepare('INSERT INTO annonces (titre, contenu, classe_id) VALUES (?, ?, ?)')
                ->execute([$titre_a, $contenu, $classe_id]);
            flash('Annonce publiée.');
        } elseif ($action === 'supprimer') {
            $pdo->prepare('DELETE FROM annonces WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('Annonce supprimée.');
        }
    } catch (PDOException $e) {
        flash('Erreur de base de données.', 'erreur');
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    header('Location: admin_annonces.php');
    exit;
}

$classes = $pdo->query('SELECT * FROM classes ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
$annonces = $pdo->query(
    'SELECT a.*, c.nom AS classe_nom FROM annonces a LEFT JOIN classes c ON c.id = a.classe_id ORDER BY a.date_pub DESC'
)->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">📣 Publier une annonce</h1>
<p class="sous-titre">Informer les élèves</p>
<?php afficher_flash(); ?>

<div class="pile">
    <div class="panneau">
        <h2>Nouvelle annonce</h2>
        <form method="post" class="formulaire-grille">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="publier">
            <div class="champ"><label>Titre</label><input type="text" name="titre" maxlength="100" required></div>
            <div class="champ"><label>Destinataires</label>
                <select name="classe_id">
                    <option value="0">Toute l'école</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>">Classe <?= htmlspecialchars($c['nom']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="champ pleine"><label>Message</label><textarea name="contenu" maxlength="2000" required></textarea></div>
            <button class="btn btn-principal">Publier</button>
        </form>
    </div>

    <?php if (!$annonces): ?>
        <div class="panneau"><p class="vide">Aucune annonce publiée.</p></div>
    <?php endif; ?>
    <?php foreach ($annonces as $a): ?>
        <article class="panneau annonce-carte">
            <div class="annonce-tete">
                <h2><?= htmlspecialchars($a['titre']) ?></h2>
                <span class="etiquette"><?= $a['classe_nom'] ? 'Classe ' . htmlspecialchars($a['classe_nom']) : 'Toute l\'école' ?></span>
            </div>
            <small class="annonce-date"><?= date_fr(strtotime($a['date_pub'])) ?></small>
            <p><?= nl2br(htmlspecialchars($a['contenu'])) ?></p>
            <form method="post" onsubmit="return confirm('Supprimer cette annonce ?')" style="margin-top:10px">
                <?= champ_csrf() ?>
                <input type="hidden" name="action" value="supprimer">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                <button class="btn btn-danger btn-petit">Supprimer</button>
            </form>
        </article>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/layout_bas.php'; ?>
