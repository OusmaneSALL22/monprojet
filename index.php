<?php
require __DIR__ . '/auth.php';
$titre = 'Tableau de bord';
$page_active = 'accueil';

// Moyenne générale pondérée par les coefficients
$stmt = $pdo->prepare(
    'SELECT m.coefficient, AVG(n.valeur) AS moyenne
     FROM matieres m JOIN notes n ON n.matiere_id = m.id
     WHERE n.eleve_id = ? GROUP BY m.id'
);
$stmt->execute([$utilisateur['id']]);
$somme = 0;
$coefs = 0;
foreach ($stmt as $ligne) {
    $somme += $ligne['moyenne'] * $ligne['coefficient'];
    $coefs += $ligne['coefficient'];
}
$moyenne_generale = $coefs > 0 ? $somme / $coefs : null;

// Absences
$stmt = $pdo->prepare('SELECT COUNT(*) AS total, SUM(justifiee = 0) AS non_justifiees FROM absences WHERE eleve_id = ?');
$stmt->execute([$utilisateur['id']]);
$abs = $stmt->fetch(PDO::FETCH_ASSOC);
$abs_total = (int) $abs['total'];
$abs_non_just = (int) $abs['non_justifiees'];

// Cours du jour
$jour = (int) date('N');
$cours = [];
if ($utilisateur['classe_id'] && $jour <= 5) {
    $stmt = $pdo->prepare(
        'SELECT e.*, m.nom AS matiere
         FROM emploi_du_temps e JOIN matieres m ON m.id = e.matiere_id
         WHERE e.classe_id = ? AND e.jour = ? ORDER BY e.heure_debut'
    );
    $stmt->execute([$utilisateur['classe_id'], $jour]);
    $cours = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Annonces
$stmt = $pdo->prepare(
    'SELECT * FROM annonces WHERE classe_id IS NULL OR classe_id = ? ORDER BY date_pub DESC LIMIT 5'
);
$stmt->execute([$utilisateur['classe_id']]);
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">Bonjour, <?= htmlspecialchars(explode(' ', $nom_affiche)[0]) ?> 👋</h1>
<p class="sous-titre"><?= ucfirst(date_fr(time())) ?></p>

<?php if ($utilisateur['role'] === 'admin'): ?>
    <div class="avis">⚙️ Tu es connecté en <strong>administrateur</strong>. <a href="admin_eleves.php">Ouvrir la gestion des élèves</a></div>
<?php elseif (!$utilisateur['classe_id']): ?>
    <div class="avis">ℹ️ Aucune classe ne t'est encore attribuée. Contacte l'administration.</div>
<?php endif; ?>

<section class="cartes-stats">
    <div class="stat">
        <span class="stat-icone">📊</span>
        <div><small>Moyenne générale</small>
        <strong><?= $moyenne_generale !== null ? fmt_note($moyenne_generale) . '/20' : '—' ?></strong></div>
    </div>
    <div class="stat">
        <span class="stat-icone">🏅</span>
        <div><small>Mention</small><strong><?= mention($moyenne_generale) ?></strong></div>
    </div>
    <div class="stat">
        <span class="stat-icone">🕒</span>
        <div><small>Absences</small>
        <strong><?= $abs_total ?> <small>(<?= $abs_non_just ?> non justifiée<?= $abs_non_just > 1 ? 's' : '' ?>)</small></strong></div>
    </div>
</section>

<section class="grille">
    <div class="panneau">
        <h2>📅 Cours d'aujourd'hui</h2>
        <?php if (empty($cours)): ?>
            <p class="vide"><?= $jour > 5 ? 'C\'est le week-end, pas de cours.' : 'Aucun cours prévu aujourd\'hui.' ?></p>
        <?php else: ?>
            <?php foreach ($cours as $c): ?>
                <div class="cours">
                    <span class="heure"><?= substr($c['heure_debut'], 0, 5) ?> - <?= substr($c['heure_fin'], 0, 5) ?></span>
                    <span><strong><?= htmlspecialchars($c['matiere']) ?></strong>
                    <small><?= htmlspecialchars(afficher_salle($c['salle'])) ?></small></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="panneau">
        <h2>📢 Annonces</h2>
        <?php if (empty($annonces)): ?>
            <p class="vide">Aucune annonce pour le moment.</p>
        <?php else: ?>
            <?php foreach ($annonces as $a): ?>
                <div class="annonce">
                    <strong><?= htmlspecialchars($a['titre']) ?></strong>
                    <small><?= date('d/m/Y', strtotime($a['date_pub'])) ?></small>
                    <p><?= htmlspecialchars($a['contenu']) ?></p>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/layout_bas.php'; ?>
