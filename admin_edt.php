<?php
require __DIR__ . '/auth.php';
exiger_role(['admin']);
$titre = 'Emploi du temps (saisie)';
$page_active = 'admin_edt';

$jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi'];
$classes = $pdo->query('SELECT * FROM classes ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
$matieres = $pdo->query('SELECT * FROM matieres ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $classe_post = (int) ($_POST['classe_id'] ?? 0);
    try {
        if (($_POST['action'] ?? '') === 'ajouter') {
            $jour = (int) ($_POST['jour'] ?? 0);
            $debut = $_POST['debut'] ?? '';
            $fin = $_POST['fin'] ?? '';
            $matiere = (int) ($_POST['matiere_id'] ?? 0);
            $salle = trim($_POST['salle'] ?? '');
            $format = '/^([01]\d|2[0-3]):[0-5]\d$/';

            $s = $pdo->prepare('SELECT id FROM classes WHERE id = ?');
            $s->execute([$classe_post]);
            if (!$s->fetch()) throw new RuntimeException('Classe inconnue.');
            $s = $pdo->prepare('SELECT id FROM matieres WHERE id = ?');
            $s->execute([$matiere]);
            if (!$s->fetch()) throw new RuntimeException('Matière inconnue.');
            if ($jour < 1 || $jour > 5) throw new RuntimeException('Jour invalide.');
            if (!preg_match($format, $debut) || !preg_match($format, $fin)) throw new RuntimeException('Heures invalides.');
            if ($fin <= $debut) throw new RuntimeException('L\'heure de fin doit être après l\'heure de début.');
            if (strlen($salle) > 20) throw new RuntimeException('Salle trop longue (20 caractères maximum).');

            $s = $pdo->prepare('SELECT id FROM emploi_du_temps WHERE classe_id = ? AND jour = ? AND heure_debut < ? AND heure_fin > ?');
            $s->execute([$classe_post, $jour, $fin, $debut]);
            if ($s->fetch()) throw new RuntimeException('Ce créneau chevauche un cours déjà prévu.');

            $pdo->prepare('INSERT INTO emploi_du_temps (classe_id, jour, heure_debut, heure_fin, matiere_id, salle) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$classe_post, $jour, $debut, $fin, $matiere, $salle]);
            flash('Cours ajouté.');
        } elseif (($_POST['action'] ?? '') === 'supprimer') {
            $pdo->prepare('DELETE FROM emploi_du_temps WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('Cours supprimé.');
        }
    } catch (PDOException $e) {
        flash('Erreur de base de données.', 'erreur');
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    header('Location: admin_edt.php?c=' . $classe_post);
    exit;
}

$classe_id = (int) ($_GET['c'] ?? 0);
if (!$classe_id && $classes) $classe_id = (int) $classes[0]['id'];

$par_jour = [];
if ($classe_id) {
    $stmt = $pdo->prepare(
        'SELECT e.*, m.nom AS matiere FROM emploi_du_temps e JOIN matieres m ON m.id = e.matiere_id
         WHERE e.classe_id = ? ORDER BY e.jour, e.heure_debut'
    );
    $stmt->execute([$classe_id]);
    foreach ($stmt as $c) $par_jour[$c['jour']][] = $c;
}

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">🗓️ Emploi du temps (saisie)</h1>
<p class="sous-titre">Construire la semaine de chaque classe</p>
<?php afficher_flash(); ?>

<?php if (!$classes || !$matieres): ?>
    <div class="avis">ℹ️ Il faut au moins une classe et une matière. Crée-les dans <strong>Classes et matières</strong>.</div>
<?php else: ?>
<div class="filtres">
    <?php foreach ($classes as $c): ?>
        <a href="admin_edt.php?c=<?= $c['id'] ?>" class="<?= $classe_id === (int) $c['id'] ? 'actif' : '' ?>">Classe <?= htmlspecialchars($c['nom']) ?></a>
    <?php endforeach; ?>
</div>

<div class="pile">
    <div class="panneau">
        <h2>➕ Ajouter un cours</h2>
        <form method="post" class="formulaire-grille">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="ajouter">
            <input type="hidden" name="classe_id" value="<?= $classe_id ?>">
            <div class="champ"><label>Jour</label>
                <select name="jour"><?php foreach ($jours as $n => $j): ?><option value="<?= $n ?>"><?= $j ?></option><?php endforeach; ?></select></div>
            <div class="champ"><label>Début</label><input type="time" name="debut" value="08:00" required></div>
            <div class="champ"><label>Fin</label><input type="time" name="fin" value="10:00" required></div>
            <div class="champ"><label>Matière</label>
                <select name="matiere_id"><?php foreach ($matieres as $m): ?><option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?></option><?php endforeach; ?></select></div>
            <div class="champ"><label>Salle</label><input type="text" name="salle" maxlength="20"></div>
            <button class="btn btn-principal">Ajouter</button>
        </form>
    </div>

    <div class="semaine">
        <?php foreach ($jours as $numero => $nom_jour): ?>
            <div class="jour">
                <h3><?= $nom_jour ?></h3>
                <?php if (empty($par_jour[$numero])): ?><p class="vide">Pas de cours</p><?php endif; ?>
                <?php foreach ($par_jour[$numero] ?? [] as $c): ?>
                    <div class="creneau c<?= $c['matiere_id'] % 7 ?>">
                        <span class="creneau-heure"><?= substr($c['heure_debut'], 0, 5) ?> - <?= substr($c['heure_fin'], 0, 5) ?></span>
                        <strong><?= htmlspecialchars($c['matiere']) ?></strong>
                        <small><?= htmlspecialchars(afficher_salle($c['salle'])) ?></small>
                        <form method="post" onsubmit="return confirm('Supprimer ce cours ?')" style="margin-top:6px">
                            <?= champ_csrf() ?>
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <input type="hidden" name="classe_id" value="<?= $classe_id ?>">
                            <button class="btn btn-danger btn-petit">Supprimer</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/layout_bas.php'; ?>
