<?php
require __DIR__ . '/auth.php';
$titre = 'Emploi du temps';
$page_active = 'edt';

$jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi'];
$par_jour = [];

if ($utilisateur['classe_id']) {
    $stmt = $pdo->prepare(
        'SELECT e.*, m.nom AS matiere
         FROM emploi_du_temps e JOIN matieres m ON m.id = e.matiere_id
         WHERE e.classe_id = ? ORDER BY e.jour, e.heure_debut'
    );
    $stmt->execute([$utilisateur['classe_id']]);
    foreach ($stmt as $c) {
        $par_jour[$c['jour']][] = $c;
    }
}
$aujourdhui = (int) date('N');

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">📅 Emploi du temps</h1>
<p class="sous-titre">Classe <?= htmlspecialchars($utilisateur['classe_nom'] ?? '—') ?></p>

<?php if (!$utilisateur['classe_id']): ?>
    <div class="avis">ℹ️ Aucune classe ne t'est attribuée, il n'y a donc pas d'emploi du temps à afficher.</div>
<?php else: ?>
<div class="semaine">
    <?php foreach ($jours as $numero => $nom_jour): ?>
        <div class="jour <?= $numero === $aujourdhui ? 'aujourdhui' : '' ?>">
            <h3><?= $nom_jour ?></h3>
            <?php if (empty($par_jour[$numero])): ?>
                <p class="vide">Pas de cours</p>
            <?php else: ?>
                <?php foreach ($par_jour[$numero] as $c): ?>
                    <div class="creneau c<?= $c['matiere_id'] % 7 ?>">
                        <span class="creneau-heure"><?= substr($c['heure_debut'], 0, 5) ?> - <?= substr($c['heure_fin'], 0, 5) ?></span>
                        <strong><?= htmlspecialchars($c['matiere']) ?></strong>
                        <small><?= htmlspecialchars(afficher_salle($c['salle'])) ?></small>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/layout_bas.php'; ?>
