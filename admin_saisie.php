<?php
require __DIR__ . '/auth.php';
exiger_role(['admin', 'enseignant']);
$titre = 'Notes et absences';
$page_active = 'saisie';

function date_ok($s) {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}
function eleve_ok(PDO $pdo, $id) {
    $s = $pdo->prepare("SELECT id FROM utilisateurs WHERE id = ? AND role = 'eleve'");
    $s->execute([$id]);
    if (!$s->fetch()) throw new RuntimeException('Élève inconnu.');
    return $id;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'ajouter_note') {
            $eleve = eleve_ok($pdo, (int) ($_POST['eleve_id'] ?? 0));
            $matiere = (int) ($_POST['matiere_id'] ?? 0);
            $valeur = str_replace(',', '.', trim($_POST['valeur'] ?? ''));
            $trimestre = (int) ($_POST['trimestre'] ?? 0);
            $date = $_POST['date_note'] ?? '';

            $s = $pdo->prepare('SELECT id FROM matieres WHERE id = ?');
            $s->execute([$matiere]);
            if (!$s->fetch()) throw new RuntimeException('Matière inconnue.');
            if (!is_numeric($valeur) || $valeur < 0 || $valeur > 20) throw new RuntimeException('La note doit être comprise entre 0 et 20.');
            if ($trimestre < 1 || $trimestre > 3) throw new RuntimeException('Trimestre invalide.');
            if (!date_ok($date)) throw new RuntimeException('Date invalide.');

            $pdo->prepare('INSERT INTO notes (eleve_id, matiere_id, valeur, trimestre, date_note) VALUES (?, ?, ?, ?, ?)')
                ->execute([$eleve, $matiere, (float) $valeur, $trimestre, $date]);
            flash('Note enregistrée.');
        } elseif ($action === 'supprimer_note') {
            $pdo->prepare('DELETE FROM notes WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('Note supprimée.');
        } elseif ($action === 'ajouter_absence') {
            $eleve = eleve_ok($pdo, (int) ($_POST['eleve_id'] ?? 0));
            $date = $_POST['date_absence'] ?? '';
            $motif = trim($_POST['motif'] ?? '');
            if (!date_ok($date)) throw new RuntimeException('Date invalide.');
            if (strlen($motif) > 100) throw new RuntimeException('Motif trop long (100 caractères maximum).');
            $pdo->prepare('INSERT INTO absences (eleve_id, date_absence, justifiee, motif) VALUES (?, ?, ?, ?)')
                ->execute([$eleve, $date, isset($_POST['justifiee']) ? 1 : 0, $motif]);
            flash('Absence enregistrée.');
        } elseif ($action === 'justifier') {
            $pdo->prepare('UPDATE absences SET justifiee = 1 WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('Absence marquée comme justifiée.');
        } elseif ($action === 'supprimer_absence') {
            $pdo->prepare('DELETE FROM absences WHERE id = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('Absence supprimée.');
        }
    } catch (PDOException $e) {
        flash('Erreur de base de données.', 'erreur');
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    header('Location: admin_saisie.php');
    exit;
}

$eleves = $pdo->query(
    "SELECT u.id, u.identifiant, u.nom_complet, c.nom AS classe_nom
     FROM utilisateurs u LEFT JOIN classes c ON c.id = u.classe_id
     WHERE u.role = 'eleve' ORDER BY c.nom, u.nom_complet, u.identifiant"
)->fetchAll(PDO::FETCH_ASSOC);
$matieres = $pdo->query('SELECT * FROM matieres ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);

$dernieres_notes = $pdo->query(
    'SELECT n.*, u.nom_complet, u.identifiant, m.nom AS matiere
     FROM notes n JOIN utilisateurs u ON u.id = n.eleve_id JOIN matieres m ON m.id = n.matiere_id
     ORDER BY n.id DESC LIMIT 10'
)->fetchAll(PDO::FETCH_ASSOC);
$dernieres_absences = $pdo->query(
    'SELECT a.*, u.nom_complet, u.identifiant
     FROM absences a JOIN utilisateurs u ON u.id = a.eleve_id
     ORDER BY a.id DESC LIMIT 10'
)->fetchAll(PDO::FETCH_ASSOC);

function nom_eleve($e) { return $e['nom_complet'] !== '' ? $e['nom_complet'] : $e['identifiant']; }

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">✏️ Notes et absences</h1>
<p class="sous-titre">Saisie des résultats et du suivi</p>
<?php afficher_flash(); ?>

<?php if (!$eleves || !$matieres): ?>
    <div class="avis">ℹ️ Il faut au moins un élève et une matière pour saisir des notes. Crée-les dans <strong>Comptes et élèves</strong> et <strong>Classes et matières</strong>.</div>
<?php else: ?>
<div class="pile">
    <div class="panneau">
        <h2>➕ Ajouter une note</h2>
        <form method="post" class="formulaire-grille">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="ajouter_note">
            <div class="champ"><label>Élève</label>
                <select name="eleve_id" required>
                    <?php foreach ($eleves as $e): ?>
                        <option value="<?= $e['id'] ?>"><?= htmlspecialchars(nom_eleve($e)) ?><?= $e['classe_nom'] ? ' (' . htmlspecialchars($e['classe_nom']) . ')' : '' ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="champ"><label>Matière</label>
                <select name="matiere_id" required>
                    <?php foreach ($matieres as $m): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="champ"><label>Note /20</label><input type="number" name="valeur" min="0" max="20" step="0.25" required></div>
            <div class="champ"><label>Trimestre</label>
                <select name="trimestre"><option>1</option><option>2</option><option>3</option></select></div>
            <div class="champ"><label>Date</label><input type="date" name="date_note" value="<?= date('Y-m-d') ?>" required></div>
            <button class="btn btn-principal">Enregistrer</button>
        </form>
    </div>

    <div class="panneau">
        <h2>🕒 Ajouter une absence</h2>
        <form method="post" class="formulaire-grille">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="ajouter_absence">
            <div class="champ"><label>Élève</label>
                <select name="eleve_id" required>
                    <?php foreach ($eleves as $e): ?>
                        <option value="<?= $e['id'] ?>"><?= htmlspecialchars(nom_eleve($e)) ?><?= $e['classe_nom'] ? ' (' . htmlspecialchars($e['classe_nom']) . ')' : '' ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="champ"><label>Date</label><input type="date" name="date_absence" value="<?= date('Y-m-d') ?>" required></div>
            <div class="champ"><label>Motif</label><input type="text" name="motif" maxlength="100"></div>
            <label class="case"><input type="checkbox" name="justifiee"> Justifiée</label>
            <button class="btn btn-principal">Enregistrer</button>
        </form>
    </div>

    <div class="panneau tableau-defile">
        <h2>Dernières notes</h2>
        <?php if (!$dernieres_notes): ?><p class="vide">Aucune note.</p><?php else: ?>
        <table class="bulletin">
            <thead><tr><th>Élève</th><th>Matière</th><th>Note</th><th>Trim.</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($dernieres_notes as $n): ?>
                <tr>
                    <td><?= htmlspecialchars(nom_eleve($n)) ?></td>
                    <td><?= htmlspecialchars($n['matiere']) ?></td>
                    <td><span class="note <?= $n['valeur'] >= 10 ? 'note-ok' : 'note-bas' ?>"><?= fmt_note($n['valeur']) ?></span></td>
                    <td><?= (int) $n['trimestre'] ?></td>
                    <td>
                        <form method="post" onsubmit="return confirm('Supprimer cette note ?')">
                            <?= champ_csrf() ?>
                            <input type="hidden" name="action" value="supprimer_note">
                            <input type="hidden" name="id" value="<?= $n['id'] ?>">
                            <button class="btn btn-danger btn-petit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="panneau tableau-defile">
        <h2>Dernières absences</h2>
        <?php if (!$dernieres_absences): ?><p class="vide">Aucune absence.</p><?php else: ?>
        <table class="bulletin">
            <thead><tr><th>Élève</th><th>Date</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($dernieres_absences as $a): ?>
                <tr>
                    <td><?= htmlspecialchars(nom_eleve($a)) ?></td>
                    <td><?= date('d/m/Y', strtotime($a['date_absence'])) ?></td>
                    <td><span class="note <?= $a['justifiee'] ? 'note-ok' : 'note-bas' ?>"><?= $a['justifiee'] ? 'Justifiée' : 'Non justifiée' ?></span></td>
                    <td class="ligne-actions">
                        <?php if (!$a['justifiee']): ?>
                        <form method="post">
                            <?= champ_csrf() ?>
                            <input type="hidden" name="action" value="justifier">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <button class="btn btn-ok btn-petit">Justifier</button>
                        </form>
                        <?php endif; ?>
                        <form method="post" onsubmit="return confirm('Supprimer cette absence ?')">
                            <?= champ_csrf() ?>
                            <input type="hidden" name="action" value="supprimer_absence">
                            <input type="hidden" name="id" value="<?= $a['id'] ?>">
                            <button class="btn btn-danger btn-petit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/layout_bas.php'; ?>
