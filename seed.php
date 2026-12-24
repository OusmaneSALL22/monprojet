<?php
// Usage : php seed.php [identifiant_admin] ["Nom Complet"]
if (php_sapi_name() !== 'cli') {
    exit('Script réservé à la ligne de commande.');
}
require __DIR__ . '/db.php';

if (!empty($argv[1])) {
    $stmt = $pdo->prepare("UPDATE utilisateurs SET role = 'admin', nom_complet = ? WHERE identifiant = ?");
    $stmt->execute([$argv[2] ?? $argv[1], $argv[1]]);
    echo $stmt->rowCount() > 0
        ? "Compte {$argv[1]} passé en administrateur.\n"
        : "Aucun compte nommé {$argv[1]}.\n";
}

if ($pdo->query('SELECT COUNT(*) FROM classes')->fetchColumn() > 0) {
    exit("Données de démonstration déjà présentes.\n");
}

$mdp_demo = bin2hex(random_bytes(6));
foreach (['3A', '3B'] as $nom) {
    $pdo->prepare('INSERT INTO classes (nom) VALUES (?)')->execute([$nom]);
}
$classe = (int) $pdo->query("SELECT id FROM classes WHERE nom = '3A'")->fetchColumn();

$matieres = [
    'Mathématiques' => 4, 'Français' => 4, 'Anglais' => 2, 'Physique-Chimie' => 3,
    'SVT' => 2, 'Histoire-Géographie' => 2, 'Informatique' => 2,
];
$ids = [];
foreach ($matieres as $nom => $coef) {
    $pdo->prepare('INSERT INTO matieres (nom, coefficient) VALUES (?, ?)')->execute([$nom, $coef]);
    $ids[$nom] = (int) $pdo->lastInsertId();
}

$pdo->prepare("INSERT INTO utilisateurs (identifiant, mot_de_passe, role, nom_complet, classe_id) VALUES (?, ?, 'eleve', ?, ?)")
    ->execute(['fatou.diop', password_hash($mdp_demo, PASSWORD_DEFAULT), 'Fatou Diop', $classe]);
$eleve = (int) $pdo->lastInsertId();

$notes = [
    'Mathématiques' => [[14.5, 1], [12, 1], [16, 2]],
    'Français' => [[13, 1], [15.5, 2]],
    'Anglais' => [[17, 1], [14, 2]],
    'Physique-Chimie' => [[9.5, 1], [11, 2]],
    'SVT' => [[12.5, 1], [13, 2]],
    'Histoire-Géographie' => [[15, 1], [8.5, 2]],
    'Informatique' => [[18, 1], [16.5, 2]],
];
$date = strtotime('-90 days');
foreach ($notes as $matiere => $liste) {
    foreach ($liste as [$valeur, $trimestre]) {
        $date += 86400 * 6;
        $pdo->prepare('INSERT INTO notes (eleve_id, matiere_id, valeur, trimestre, date_note) VALUES (?, ?, ?, ?, ?)')
            ->execute([$eleve, $ids[$matiere], $valeur, $trimestre, date('Y-m-d', $date)]);
    }
}

$emploi = [
    [1, '08:00', '10:00', 'Mathématiques', 'B12'], [1, '10:15', '12:15', 'Français', 'B12'],
    [2, '08:00', '10:00', 'Physique-Chimie', 'Labo 1'], [2, '10:15', '12:15', 'Anglais', 'B14'],
    [3, '08:00', '10:00', 'Informatique', 'Salle info'], [3, '10:15', '11:15', 'SVT', 'Labo 2'],
    [4, '08:00', '10:00', 'Histoire-Géographie', 'B10'], [4, '10:15', '12:15', 'Mathématiques', 'B12'],
    [5, '08:00', '10:00', 'Français', 'B12'], [5, '10:15', '12:15', 'Informatique', 'Salle info'],
];
foreach ($emploi as [$j, $debut, $fin, $matiere, $salle]) {
    $pdo->prepare('INSERT INTO emploi_du_temps (classe_id, jour, heure_debut, heure_fin, matiere_id, salle) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$classe, $j, $debut, $fin, $ids[$matiere], $salle]);
}

$pdo->prepare('INSERT INTO absences (eleve_id, date_absence, justifiee, motif) VALUES (?, ?, 1, ?)')
    ->execute([$eleve, date('Y-m-d', strtotime('-20 days')), 'Rendez-vous médical']);
$pdo->prepare('INSERT INTO absences (eleve_id, date_absence, justifiee, motif) VALUES (?, ?, 0, ?)')
    ->execute([$eleve, date('Y-m-d', strtotime('-5 days')), '']);

$annonces = [
    ['Bienvenue sur le portail', 'Retrouvez ici vos notes, votre emploi du temps et les informations de l\'école.', null],
    ['Réunion parents-professeurs', 'La réunion aura lieu samedi prochain à 9h dans la salle polyvalente.', null],
    ['Devoir de mathématiques', 'Le devoir de la classe 3A est reporté à jeudi.', $classe],
];
foreach ($annonces as [$titre, $contenu, $cl]) {
    $pdo->prepare('INSERT INTO annonces (titre, contenu, classe_id) VALUES (?, ?, ?)')->execute([$titre, $contenu, $cl]);
}

echo "Données de démonstration créées.\n";
echo "Compte élève de test : fatou.diop / $mdp_demo\n";
