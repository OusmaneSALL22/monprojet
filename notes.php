<?php
require __DIR__ . '/auth.php';
$titre = 'Mes notes';
$page_active = 'notes';

$t = (int) ($_GET['t'] ?? 0);
if ($t < 1 || $t > 3) $t = 0;

$matieres = $pdo->query('SELECT * FROM matieres ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    'SELECT * FROM notes WHERE eleve_id = ? AND (? = 0 OR trimestre = ?) ORDER BY date_note'
);
$stmt->execute([$utilisateur['id'], $t, $t]);
$par_matiere = [];
foreach ($stmt as $n) {
    $par_matiere[$n['matiere_id']][] = $n;
}

$somme = 0;
$coefs = 0;
$lignes = [];
foreach ($matieres as $m) {
    $liste = $par_matiere[$m['id']] ?? [];
    $moyenne = null;
    if ($liste) {
        $moyenne = array_sum(array_column($liste, 'valeur')) / count($liste);
        $somme += $moyenne * $m['coefficient'];
        $coefs += $m['coefficient'];
    }
    $lignes[] = ['matiere' => $m, 'notes' => $liste, 'moyenne' => $moyenne];
}
$moyenne_generale = $coefs > 0 ? $somme / $coefs : null;

require __DIR__ . '/layout_haut.php';
?>
<h1 class="titre-page">📝 Mes notes</h1>
<p class="sous-titre">Bulletin de <?= htmlspecialchars($nom_affiche) ?></p>

<div class="filtres">
    <a href="notes.php" class="<?= $t === 0 ? 'actif' : '' ?>">Année</a>
    <a href="notes.php?t=1" class="<?= $t === 1 ? 'actif' : '' ?>">Trimestre 1</a>
    <a href="notes.php?t=2" class="<?= $t === 2 ? 'actif' : '' ?>">Trimestre 2</a>
    <a href="notes.php?t=3" class="<?= $t === 3 ? 'actif' : '' ?>">Trimestre 3</a>
    <a href="bulletin.php?t=<?= $t ?>" target="_blank">🖨️ Version imprimable</a>
</div>

<div class="panneau">
    <table class="bulletin">
        <thead>
            <tr><th>Matière</th><th>Coef.</th><th>Notes</th><th>Moyenne</th></tr>
        </thead>
        <tbody>
        <?php foreach ($lignes as $l): ?>
            <tr>
                <td><strong><?= htmlspecialchars($l['matiere']['nom']) ?></strong></td>
                <td><?= (int) $l['matiere']['coefficient'] ?></td>
                <td>
                    <div class="puces">
                    <?php foreach ($l['notes'] as $n): ?>
                        <span class="note <?= $n['valeur'] >= 10 ? 'note-ok' : 'note-bas' ?>"><?= fmt_note($n['valeur']) ?></span>
                    <?php endforeach; ?>
                    <?php if (!$l['notes']): ?><span class="vide">Aucune note</span><?php endif; ?>
                    </div>
                </td>
                <td><?php if ($l['moyenne'] !== null): ?>
                    <strong><?= fmt_note($l['moyenne']) ?></strong>
                <?php else: ?>—<?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">Moyenne générale · <?= mention($moyenne_generale) ?></td>
                <td><?= $moyenne_generale !== null ? fmt_note($moyenne_generale) . '/20' : '—' ?></td>
            </tr>
        </tfoot>
    </table>
</div>
<?php require __DIR__ . '/layout_bas.php'; ?>
