<?php
require __DIR__ . '/auth.php';

$eleve_id = (int) $utilisateur['id'];
if ($utilisateur['role'] !== 'eleve' && isset($_GET['eleve'])) {
    $eleve_id = (int) $_GET['eleve'];
}
$t = (int) ($_GET['t'] ?? 0);
if ($t < 1 || $t > 3) $t = 0;

$stmt = $pdo->prepare(
    "SELECT u.*, c.nom AS classe_nom FROM utilisateurs u
     LEFT JOIN classes c ON c.id = u.classe_id WHERE u.id = ? AND u.role = 'eleve'"
);
$stmt->execute([$eleve_id]);
$eleve = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$eleve) {
    exit('Élève introuvable. Les administrateurs peuvent ouvrir bulletin.php?eleve=NUMERO.');
}

$matieres = $pdo->query('SELECT * FROM matieres ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->prepare('SELECT * FROM notes WHERE eleve_id = ? AND (? = 0 OR trimestre = ?) ORDER BY date_note');
$stmt->execute([$eleve_id, $t, $t]);
$par_matiere = [];
foreach ($stmt as $n) $par_matiere[$n['matiere_id']][] = $n;

$somme = 0;
$coefs = 0;
$lignes = [];
foreach ($matieres as $m) {
    $liste = $par_matiere[$m['id']] ?? [];
    $moyenne = $liste ? array_sum(array_column($liste, 'valeur')) / count($liste) : null;
    if ($moyenne !== null) {
        $somme += $moyenne * $m['coefficient'];
        $coefs += $m['coefficient'];
    }
    $lignes[] = ['m' => $m, 'notes' => $liste, 'moyenne' => $moyenne];
}
$moyenne_generale = $coefs > 0 ? $somme / $coefs : null;
$nom = $eleve['nom_complet'] !== '' ? $eleve['nom_complet'] : $eleve['identifiant'];
$periode = $t ? "Trimestre $t" : 'Année complète';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulletin - <?= htmlspecialchars($nom) ?></title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", system-ui, sans-serif; color: #111827; max-width: 820px; margin: 0 auto; padding: 30px 20px; }
        .entete { display: flex; justify-content: space-between; border-bottom: 3px solid #4f46e5; padding-bottom: 14px; margin-bottom: 20px; }
        .entete h1 { font-size: 1.5rem; color: #4f46e5; }
        .entete p { color: #6b7280; font-size: .9rem; }
        .identite { background: #f3f4f6; border-radius: 10px; padding: 14px 18px; margin-bottom: 20px; line-height: 1.7; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; background: #eef2ff; color: #3730a3; font-size: .8rem; text-transform: uppercase; padding: 10px; }
        td { padding: 10px; border-bottom: 1px solid #e5e7eb; }
        tfoot td { font-weight: 700; background: #f9fafb; border-bottom: none; }
        .bas { margin-top: 30px; color: #6b7280; font-size: .85rem; display: flex; justify-content: space-between; }
        .actions { margin-bottom: 20px; display: flex; gap: 10px; }
        .actions button, .actions a { background: #4f46e5; color: #fff; border: none; border-radius: 8px; padding: 10px 16px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        .actions a { background: #e5e7eb; color: #374151; }
        @media print { .actions { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="actions">
        <button onclick="window.print()">🖨️ Imprimer / Enregistrer en PDF</button>
        <a href="notes.php">← Retour</a>
    </div>

    <div class="entete">
        <div><h1>🎓 Bulletin de notes</h1><p><?= $periode ?></p></div>
        <p>Édité le <?= date('d/m/Y') ?></p>
    </div>

    <div class="identite">
        <strong>Élève :</strong> <?= htmlspecialchars($nom) ?><br>
        <strong>Classe :</strong> <?= htmlspecialchars($eleve['classe_nom'] ?? '—') ?><br>
        <strong>Identifiant :</strong> <?= htmlspecialchars($eleve['identifiant']) ?>
    </div>

    <table>
        <thead><tr><th>Matière</th><th>Coef.</th><th>Notes</th><th>Moyenne</th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $l): ?>
            <tr>
                <td><?= htmlspecialchars($l['m']['nom']) ?></td>
                <td><?= (int) $l['m']['coefficient'] ?></td>
                <td><?= $l['notes'] ? implode(' · ', array_map(fn($n) => fmt_note($n['valeur']), $l['notes'])) : '—' ?></td>
                <td><?= $l['moyenne'] !== null ? '<strong>' . fmt_note($l['moyenne']) . '</strong>' : '—' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3">Moyenne générale · Mention : <?= mention($moyenne_generale) ?></td>
                <td><?= $moyenne_generale !== null ? fmt_note($moyenne_generale) . '/20' : '—' ?></td>
            </tr>
        </tfoot>
    </table>

    <div class="bas"><span>Portail scolaire</span><span>Document non officiel, généré automatiquement</span></div>
</body>
</html>
