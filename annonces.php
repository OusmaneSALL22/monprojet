<?php
require __DIR__ . '/auth.php';
$titre = 'Annonces';
$page_active = 'annonces';

$stmt = $pdo->prepare(
    'SELECT a.*, c.nom AS classe_nom
     FROM annonces a LEFT JOIN classes c ON c.id = a.classe_id
     WHERE a.classe_id IS NULL OR a.classe_id = ?
     ORDER BY a.date_pub DESC'
);
$stmt->execute([$utilisateur['classe_id']]);
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">📢 Annonces</h1>
<p class="sous-titre">Les informations de l'école</p>

<?php if (empty($annonces)): ?>
    <div class="panneau"><p class="vide">Aucune annonce pour le moment.</p></div>
<?php else: ?>
    <?php foreach ($annonces as $a): ?>
        <article class="panneau annonce-carte">
            <div class="annonce-tete">
                <h2><?= htmlspecialchars($a['titre']) ?></h2>
                <span class="etiquette"><?= $a['classe_nom'] ? 'Classe ' . htmlspecialchars($a['classe_nom']) : 'Toute l\'école' ?></span>
            </div>
            <small class="annonce-date"><?= date_fr(strtotime($a['date_pub'])) ?></small>
            <p><?= nl2br(htmlspecialchars($a['contenu'])) ?></p>
        </article>
    <?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/layout_bas.php'; ?>
