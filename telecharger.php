<?php
require __DIR__ . '/auth.php';

$stmt = $pdo->prepare('SELECT * FROM documents WHERE id = ?');
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$d = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$d) {
    http_response_code(404);
    exit('Document introuvable.');
}

$autorise = in_array($utilisateur['role'], ['admin', 'enseignant'], true)
    || $d['classe_id'] === null
    || (int) $d['classe_id'] === (int) $utilisateur['classe_id'];
if (!$autorise) {
    http_response_code(403);
    exit('Accès refusé.');
}

$chemin = DOSSIER_STOCKAGE . '/' . $d['fichier_stocke'];
if (!preg_match('/^[a-f0-9]{32}\.[a-z0-9]{2,5}$/', $d['fichier_stocke']) || !is_file($chemin)) {
    http_response_code(404);
    exit('Fichier introuvable sur le serveur.');
}

session_write_close();
$nom_ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $d['fichier_nom']);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $nom_ascii . '"; filename*=UTF-8\'\'' . rawurlencode($d['fichier_nom']));
header('Content-Length: ' . filesize($chemin));
header('X-Content-Type-Options: nosniff');
readfile($chemin);
