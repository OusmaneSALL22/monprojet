<?php
require __DIR__ . '/auth.php';
$titre = 'Absences';
$page_active = 'absences';

$stmt = $pdo->prepare('SELECT * FROM absences WHERE eleve_id = ? ORDER BY date_absence DESC');
$stmt->execute([$utilisateur['id']]);
$absences = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = count($absences);
$justifiees = count(array_filter($absences, fn($a) => (int) $a['justifiee'] === 1));
$non_justifiees = $total - $justifiees;

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">🕒 Absences</h1>
<p class="sous-titre">Suivi de ton assiduité</p>

<section class="cartes-stats">
    <div class="stat"><span class="stat-icone">📋</span><div><small>Total</small><strong><?= $total ?></strong></div></div>
    <div class="stat"><span class="stat-icone">✅</span><div><small>Justifiées</small><strong><?= $justifiees ?></strong></div></div>
    <div class="stat"><span class="stat-icone">⚠️</span><div><small>Non justifiées</small><strong><?= $non_justifiees ?></strong></div></div>
</section>

<div class="panneau">
    <?php if (empty($absences)): ?>
        <p class="vide">Aucune absence enregistrée. Bravo pour ton assiduité ! 🎉</p>
    <?php else: ?>
        <table class="bulletin">
            <thead><tr><th>Date</th><th>Statut</th><th>Motif</th></tr></thead>
            <tbody>
            <?php foreach ($absences as $a): ?>
                <tr>
                    <td><?= date_fr(strtotime($a['date_absence'])) ?></td>
                    <td>
                        <?php if ($a['justifiee']): ?>
                            <span class="note note-ok">Justifiée</span>
                        <?php else: ?>
                            <span class="note note-bas">Non justifiée</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $a['motif'] !== '' ? htmlspecialchars($a['motif']) : '—' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/layout_bas.php'; ?>
