<?php
require __DIR__ . '/auth.php';
$titre = 'Documents et devoirs';
$page_active = 'documents';

$stmt = $pdo->prepare(
    'SELECT d.*, m.nom AS matiere, c.nom AS classe_nom
     FROM documents d LEFT JOIN matieres m ON m.id = d.matiere_id LEFT JOIN classes c ON c.id = d.classe_id
     WHERE d.classe_id IS NULL OR d.classe_id = ?
     ORDER BY d.date_pub DESC'
);
$stmt->execute([$utilisateur['classe_id']]);
$tous = $stmt->fetchAll(PDO::FETCH_ASSOC);

$devoirs = array_values(array_filter($tous, fn($d) => $d['type'] === 'devoir'));
$ressources = array_values(array_filter($tous, fn($d) => $d['type'] !== 'devoir'));
usort($devoirs, fn($a, $b) => strcmp($a['date_limite'] ?? '9999-12-31', $b['date_limite'] ?? '9999-12-31'));

function echeance($date_limite) {
    if (!$date_limite) return null;
    $jours = (int) round((strtotime($date_limite) - strtotime(date('Y-m-d'))) / 86400);
    if ($jours < 0) return ['Date dépassée', 'note-bas'];
    if ($jours === 0) return ['Aujourd\'hui', 'note-alerte'];
    if ($jours === 1) return ['Demain', 'note-alerte'];
    if ($jours <= 3) return ["Dans $jours jours", 'note-alerte'];
    return ["Dans $jours jours", 'note-ok'];
}

function afficher_document($d) {
    $e = echeance($d['date_limite']); ?>
    <div class="doc">
        <span class="doc-icone"><?= $d['type'] === 'devoir' ? '📝' : '📄' ?></span>
        <div class="doc-corps">
            <strong><?= htmlspecialchars($d['titre']) ?></strong>
            <small>
                <?= $d['matiere'] ? htmlspecialchars($d['matiere']) . ' · ' : '' ?>Publié le <?= date('d/m/Y', strtotime($d['date_pub'])) ?>
                <?= $d['date_limite'] ? ' · À rendre le ' . date('d/m/Y', strtotime($d['date_limite'])) : '' ?>
            </small>
            <?php if ($d['description'] !== ''): ?><p><?= htmlspecialchars($d['description']) ?></p><?php endif; ?>
            <small><?= htmlspecialchars($d['fichier_nom']) ?> (<?= taille_lisible($d['taille']) ?>)</small>
        </div>
        <?php if ($e): ?><span class="note <?= $e[1] ?>"><?= $e[0] ?></span><?php endif; ?>
        <a href="telecharger.php?id=<?= $d['id'] ?>" class="lien-bouton">Télécharger</a>
    </div>
<?php }

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">📎 Documents et devoirs</h1>
<p class="sous-titre">Ressources et travaux à rendre</p>

<div class="pile">
    <div class="panneau">
        <h2>📝 Devoirs à rendre (<?= count($devoirs) ?>)</h2>
        <?php if (!$devoirs): ?><p class="vide">Aucun devoir pour le moment.</p><?php endif; ?>
        <?php foreach ($devoirs as $d) afficher_document($d); ?>
    </div>
    <div class="panneau">
        <h2>📚 Cours et ressources (<?= count($ressources) ?>)</h2>
        <?php if (!$ressources): ?><p class="vide">Aucun document pour le moment.</p><?php endif; ?>
        <?php foreach ($ressources as $d) afficher_document($d); ?>
    </div>
</div>
<?php require __DIR__ . '/layout_bas.php'; ?>
