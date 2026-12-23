<?php
require __DIR__ . '/auth.php';
exiger_role(['admin', 'enseignant']);
$titre = 'Publier un document';
$page_active = 'admin_documents';

$taille_max = 2 * 1024 * 1024;
$extensions = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'png', 'jpg', 'jpeg'];
$types = ['devoir' => 'Devoir', 'cours' => 'Cours', 'autre' => 'Autre'];

function date_ok($s) {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'publier') {
            $titre_d = trim($_POST['titre'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $type = $_POST['type'] ?? 'cours';
            $classe_id = (int) ($_POST['classe_id'] ?? 0) ?: null;
            $matiere_id = (int) ($_POST['matiere_id'] ?? 0) ?: null;
            $date_limite = trim($_POST['date_limite'] ?? '');

            if ($titre_d === '' || strlen($titre_d) > 100) throw new RuntimeException('Titre obligatoire (100 caractères maximum).');
            if (strlen($description) > 500) throw new RuntimeException('Description trop longue (500 caractères maximum).');
            if (!isset($types[$type])) throw new RuntimeException('Type invalide.');
            if ($classe_id) {
                $s = $pdo->prepare('SELECT id FROM classes WHERE id = ?');
                $s->execute([$classe_id]);
                if (!$s->fetch()) throw new RuntimeException('Classe inconnue.');
            }
            if ($matiere_id) {
                $s = $pdo->prepare('SELECT id FROM matieres WHERE id = ?');
                $s->execute([$matiere_id]);
                if (!$s->fetch()) throw new RuntimeException('Matière inconnue.');
            }
            if ($type !== 'devoir') $date_limite = '';
            if ($date_limite !== '' && !date_ok($date_limite)) throw new RuntimeException('Date limite invalide.');

            $f = $_FILES['fichier'] ?? null;
            if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Choisis un fichier.');
            if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) throw new RuntimeException('Fichier trop volumineux (2 Mo maximum).');
            if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Échec de l\'envoi du fichier.');
            if ($f['size'] > $taille_max) throw new RuntimeException('Fichier trop volumineux (2 Mo maximum).');
            if (!is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Fichier invalide.');

            $nom_orig = basename(str_replace('\\', '/', $f['name']));
            $ext = strtolower(pathinfo($nom_orig, PATHINFO_EXTENSION));
            if (!in_array($ext, $extensions, true)) {
                throw new RuntimeException('Type de fichier non autorisé. Formats acceptés : ' . implode(', ', $extensions) . '.');
            }
            $nom_propre = preg_replace('/[^\pL\pN \._()\-]/u', '_', $nom_orig);
            if ($nom_propre === null || $nom_propre === '') $nom_propre = 'document.' . $ext;
            $nom_propre = substr($nom_propre, 0, 100);

            if (!is_dir(DOSSIER_STOCKAGE) && !mkdir(DOSSIER_STOCKAGE, 0750, true)) {
                throw new RuntimeException('Impossible de créer le dossier de stockage.');
            }
            $stocke = bin2hex(random_bytes(16)) . '.' . $ext;
            $chemin = DOSSIER_STOCKAGE . '/' . $stocke;
            if (!move_uploaded_file($f['tmp_name'], $chemin)) {
                throw new RuntimeException('Impossible d\'enregistrer le fichier.');
            }

            try {
                $pdo->prepare(
                    'INSERT INTO documents (titre, description, type, fichier_nom, fichier_stocke, taille, classe_id, matiere_id, date_limite, auteur_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([$titre_d, $description, $type, $nom_propre, $stocke, (int) $f['size'], $classe_id, $matiere_id,
                            $date_limite !== '' ? $date_limite : null, $utilisateur['id']]);
            } catch (PDOException $e) {
                unlink($chemin);
                throw $e;
            }
            flash('Document publié.');
        } elseif ($action === 'supprimer') {
            $s = $pdo->prepare('SELECT fichier_stocke FROM documents WHERE id = ?');
            $s->execute([(int) ($_POST['id'] ?? 0)]);
            $d = $s->fetch(PDO::FETCH_ASSOC);
            if ($d) {
                if (preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,5}$/', $d['fichier_stocke'])) {
                    @unlink(DOSSIER_STOCKAGE . '/' . $d['fichier_stocke']);
                }
                $pdo->prepare('DELETE FROM documents WHERE id = ?')->execute([(int) $_POST['id']]);
            }
            flash('Document supprimé.');
        }
    } catch (PDOException $e) {
        flash('Erreur de base de données.', 'erreur');
    } catch (RuntimeException $e) {
        flash($e->getMessage(), 'erreur');
    }
    header('Location: admin_documents.php');
    exit;
}

$classes = $pdo->query('SELECT * FROM classes ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
$matieres = $pdo->query('SELECT * FROM matieres ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
$documents = $pdo->query(
    'SELECT d.*, c.nom AS classe_nom, m.nom AS matiere
     FROM documents d LEFT JOIN classes c ON c.id = d.classe_id LEFT JOIN matieres m ON m.id = d.matiere_id
     ORDER BY d.date_pub DESC'
)->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">📤 Publier un document</h1>
<p class="sous-titre">Cours, devoirs et ressources pour les élèves</p>
<?php afficher_flash(); ?>

<div class="pile">
    <div class="panneau">
        <h2>Nouveau document</h2>
        <form method="post" enctype="multipart/form-data" class="formulaire-grille">
            <?= champ_csrf() ?>
            <input type="hidden" name="action" value="publier">
            <div class="champ"><label>Titre</label><input type="text" name="titre" maxlength="100" required></div>
            <div class="champ"><label>Type</label>
                <select name="type"><?php foreach ($types as $cle => $lib): ?><option value="<?= $cle ?>"><?= $lib ?></option><?php endforeach; ?></select></div>
            <div class="champ"><label>Destinataires</label>
                <select name="classe_id"><option value="0">Toute l'école</option>
                <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>">Classe <?= htmlspecialchars($c['nom']) ?></option><?php endforeach; ?></select></div>
            <div class="champ"><label>Matière</label>
                <select name="matiere_id"><option value="0">Aucune</option>
                <?php foreach ($matieres as $m): ?><option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nom']) ?></option><?php endforeach; ?></select></div>
            <div class="champ"><label>Date limite (devoir)</label><input type="date" name="date_limite"></div>
            <div class="champ"><label>Fichier (2 Mo max)</label><input type="file" name="fichier" required></div>
            <div class="champ pleine"><label>Description (facultatif)</label><input type="text" name="description" maxlength="500"></div>
            <button class="btn btn-principal">Publier</button>
        </form>
    </div>

    <div class="panneau">
        <h2>Documents publiés (<?= count($documents) ?>)</h2>
        <?php if (!$documents): ?><p class="vide">Aucun document.</p><?php endif; ?>
        <?php foreach ($documents as $d): ?>
            <div class="doc">
                <span class="doc-icone"><?= $d['type'] === 'devoir' ? '📝' : '📄' ?></span>
                <div class="doc-corps">
                    <strong><?= htmlspecialchars($d['titre']) ?></strong>
                    <small>
                        <?= $types[$d['type']] ?>
                        · <?= $d['classe_nom'] ? 'Classe ' . htmlspecialchars($d['classe_nom']) : 'Toute l\'école' ?>
                        <?= $d['matiere'] ? ' · ' . htmlspecialchars($d['matiere']) : '' ?>
                        <?= $d['date_limite'] ? ' · À rendre le ' . date('d/m/Y', strtotime($d['date_limite'])) : '' ?>
                    </small>
                    <small><?= htmlspecialchars($d['fichier_nom']) ?> (<?= taille_lisible($d['taille']) ?>)</small>
                </div>
                <a href="telecharger.php?id=<?= $d['id'] ?>" class="lien-bouton">Télécharger</a>
                <form method="post" onsubmit="return confirm('Supprimer ce document ?')">
                    <?= champ_csrf() ?>
                    <input type="hidden" name="action" value="supprimer">
                    <input type="hidden" name="id" value="<?= $d['id'] ?>">
                    <button class="btn btn-danger btn-petit">Supprimer</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/layout_bas.php'; ?>
