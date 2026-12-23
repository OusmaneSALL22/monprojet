<?php
$titre = $titre ?? 'Portail';
$page_active = $page_active ?? '';

function lien_menu($fichier, $icone, $libelle, $actif, $cle) {
    $classe = $actif === $cle ? 'actif' : '';
    echo '<a href="' . $fichier . '" class="' . $classe . '">' . $icone . ' ' . $libelle . '</a>';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($titre) ?> · Portail scolaire</title>
    <link rel="stylesheet" href="portail.css">
</head>
<body>
<div class="portail">
    <aside class="menu">
        <div class="logo">🎓 Portail scolaire</div>
        <nav>
            <?php
            lien_menu('index.php', '🏠', 'Tableau de bord', $page_active, 'accueil');
            lien_menu('notes.php', '📝', 'Mes notes', $page_active, 'notes');
            lien_menu('emploi_du_temps.php', '📅', 'Emploi du temps', $page_active, 'edt');
            lien_menu('absences.php', '🕒', 'Absences', $page_active, 'absences');
            lien_menu('annonces.php', '📢', 'Annonces', $page_active, 'annonces');
            if ($utilisateur['role'] === 'admin') {
                lien_menu('gestion_eleves.php', '⚙️', 'Gestion des élèves', $page_active, 'gestion');
            }
            ?>
        </nav>
        <div class="profil-bas">
            <div class="pastille"><?= htmlspecialchars(premiere_lettre($nom_affiche)) ?></div>
            <div class="profil-texte">
                <strong><?= htmlspecialchars($nom_affiche) ?></strong>
                <small><?= libelle_role($utilisateur['role']) ?><?= $utilisateur['classe_nom'] ? ' · ' . htmlspecialchars($utilisateur['classe_nom']) : '' ?></small>
            </div>
            <a href="deconnexion.php" class="deco" title="Déconnexion">⏻</a>
        </div>
    </aside>
    <main class="contenu">
